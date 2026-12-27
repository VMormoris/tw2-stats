'''Retry, outage and timeout handling, with a fake clock and no network
'''
import importlib.util
import os
import socket
import threading
import time
import types
import unittest
from unittest import mock

import socketio
import websocket

import tw2client
import WorldDumper
from WorldDumper import TIMEOUT

dumper_app_spec = importlib.util.spec_from_file_location(
    'dumper_app', os.path.join(os.path.dirname(__file__), '..', 'dumper-app.py'))
dumper_app = importlib.util.module_from_spec(dumper_app_spec)
dumper_app_spec.loader.exec_module(dumper_app)

URL = 'wss://en1.example.test'
#When attempts start if each one fails at once: waits of 15, 30, 60, 120 and 240 seconds
CONNECT_ATTEMPTS = [0.0, 15.0, 45.0, 105.0, 225.0, 465.0]
#The same, with the 10 seconds every login waits for an answer
LOGIN_ATTEMPTS = [0.0, 25.0, 65.0, 135.0, 265.0, 515.0]


class RetriedForever(BaseException):
    '''Not an Exception, so dump_worlds() can't skip past it
    '''


class FakeClock:
    '''Stands in for the time module, sleep() only moves the clock forward
    '''

    def __init__(self):
        self.now = 0.0
        self.time = time.time
        self.localtime = time.localtime
        self.strftime = time.strftime

    def monotonic(self):
        return self.now

    def sleep(self, seconds):
        if seconds < 0:
            raise AssertionError('negative sleep')
        self.now += seconds
        #Fails a test that would otherwise retry forever
        if self.now > 10 * TIMEOUT:
            raise RetriedForever('still retrying after ' + str(self.now) + ' seconds')


class ConnectionDeadlineTest(unittest.TestCase):

    def setUp(self):
        self.clock = FakeClock()
        fake_time = types.SimpleNamespace(**{name: getattr(self.clock, name)
            for name in ('monotonic', 'sleep', 'time', 'localtime', 'strftime')})
        for patch in (
            mock.patch.object(tw2client, 'time', fake_time),
            mock.patch.object(WorldDumper, 'time', fake_time),
            mock.patch('socketio.Client'),
            mock.patch('builtins.print'),
        ):
            patch.start()
            self.addCleanup(patch.stop)
        #Every socketio.Client() returns this one mock
        self.sio = socketio.Client.return_value
        self.connections = []
        self.sio.connect.side_effect = self.connect
        self.down = set()
        #The game server: message type -> answer or a function of the message, unanswered when missing
        self.answers = {}
        self.unhandled = []
        self.handlers = {}
        self.sio.on.side_effect = lambda event: lambda handler: self.handlers.setdefault(event, handler)
        self.sio.emit.side_effect = self.emit

    def connect(self, url, **kwargs):
        self.connections.append(self.clock.now)
        if url in self.down:
            raise socketio.exceptions.ConnectionError('Connection error')

    def emit(self, event, msg):
        #tw2Client registers the message's callback right before each emit
        handler = self.handlers.pop('msg')
        if msg['type'] not in self.answers:
            return
        answer = self.answers[msg['type']]
        self.unhandled.append((handler, answer(msg) if callable(answer) else answer))
        #An emit from inside a handler only queues its answer
        if len(self.unhandled) == 1:
            while self.unhandled:
                handler, answer = self.unhandled[0]
                for message in answer if isinstance(answer, list) else [answer]:
                    handler(message)
                self.unhandled.pop(0)

    def area(self, villages):
        '''Answers a map request with the given villages
        '''
        return lambda msg: {'type': 'Map/villageData', 'data': {'x': msg['data']['x'], 'y': msg['data']['y'], 'villages': villages}}

    def dumper(self, world='en1'):
        return WorldDumper.WorldDumper({
            'server': 'wss://' + world + '.example.test',
            'token': '',
            'name': 'user',
            'pass': 'pass',
            'world': world,
        })

    def emitted(self, type):
        return [c.args[1] for c in self.sio.emit.call_args_list if c.args[1]['type'] == type]

    def test_constructor_does_not_connect(self):
        self.down.add(URL)
        self.dumper()
        self.assertEqual(self.connections, [])
        self.assertEqual(self.clock.now, 0.0)

    def test_outage_backs_off_and_gives_up_before_the_deadline(self):
        self.down.add(URL)
        dumper = self.dumper()
        dumper.start()
        self.assertEqual(self.connections, CONNECT_ATTEMPTS)
        self.assertLessEqual(self.clock.now, TIMEOUT)
        self.assertEqual(self.emitted('Authentication/login'), [])
        self.assertFalse(dumper.isFinished())

    def test_logs_in_once_the_server_is_back(self):
        failures = iter(range(2))
        def connect(url, **kwargs):
            self.connections.append(self.clock.now)
            if next(failures, None) is not None:
                raise socketio.exceptions.ConnectionError('Connection error')
        self.sio.connect.side_effect = connect
        login_times = []
        self.sio.emit.side_effect = lambda event, msg: login_times.append(self.clock.now)
        self.dumper().start()
        self.assertEqual(self.connections[:3], CONNECT_ATTEMPTS[:3])
        self.assertEqual(login_times[0], CONNECT_ATTEMPTS[2])

    def test_rejected_login_backs_off_and_gives_up_before_the_deadline(self):
        #As during the game's maintenance
        self.answers['Authentication/login'] = {'type': 'System/error', 'data': {}}
        login_times = []
        emit = self.emit
        def record(event, msg):
            login_times.append(self.clock.now)
            emit(event, msg)
        self.sio.emit.side_effect = record
        dumper = self.dumper()
        dumper.start()
        self.assertEqual(login_times, LOGIN_ATTEMPTS)
        self.assertLessEqual(self.clock.now, TIMEOUT)
        self.assertFalse(dumper.isFinished())

    def test_unanswered_login_backs_off_and_gives_up_before_the_deadline(self):
        login_times = []
        self.sio.emit.side_effect = lambda event, msg: login_times.append(self.clock.now)
        dumper = self.dumper()
        dumper.start()
        self.assertEqual(login_times, LOGIN_ATTEMPTS)
        self.assertLessEqual(self.clock.now, TIMEOUT)
        self.assertFalse(dumper.isFinished())
        self.assertEqual(self.sio.method_calls[-1], mock.call.disconnect())

    def test_unanswered_login_disconnects_before_the_wait(self):
        last_calls = []
        sleep = self.clock.sleep
        def record(seconds):
            if seconds == WorldDumper.FIRST_RETRY:
                last_calls.append(self.sio.method_calls[-1])
            sleep(seconds)
        with mock.patch.object(WorldDumper.time, 'sleep', record):
            self.dumper().start()
        self.assertEqual(last_calls, [mock.call.disconnect()])

    def test_dump_finished_during_the_login_wait_is_not_retried(self):
        self.answers.update({
            'Authentication/login': {'type': 'Login/success', 'data': {'player_id': 7}},
            'Authentication/selectCharacter': {'type': 'Authentication/characterSelected', 'data': {'tokenEmit': 'token'}},
            'Map/getVillagesByArea': self.area([]),
            'Ranking/getTribeRanking': {'type': 'Ranking/tribe', 'data': {'total': 0, 'offset': 0, 'ranking': []}},
            'Ranking/getCharacterRanking': {'type': 'Ranking/character', 'data': {'total': 0, 'offset': 0, 'ranking': []}},
        })
        main = threading.current_thread()
        #The callbacks have ended, or are held up in a slow disconnect
        settled = threading.Event()
        checked = threading.Event()
        threads = []
        def answer(event, msg):
            self.emit(event, msg)
            settled.set()
        def emit(event, msg):
            if threading.current_thread() is main:
                threads.append(threading.Thread(target=answer, args=(event, msg)))
                threads[-1].start()
            else:
                self.emit(event, msg)
        def disconnect():
            if threading.current_thread() is not main:
                settled.set()
                checked.wait(5)
        sleep = self.clock.sleep
        def main_sleep(seconds):
            if threading.current_thread() is main:
                if seconds == 10:
                    settled.wait(5)
                else:
                    #start() has made its check and is retrying
                    checked.set()
                    threads[-1].join(5)
            sleep(seconds)
        self.sio.emit.side_effect = emit
        self.sio.disconnect.side_effect = disconnect
        with mock.patch('builtins.open', mock.mock_open()), mock.patch.object(WorldDumper.pgdb, 'connect'), \
                mock.patch.object(WorldDumper.time, 'sleep', main_sleep):
            dumper = self.dumper()
            dumper.start()
        self.assertEqual(self.connections, [0.0])
        self.assertTrue(dumper.isFinished())

    def test_failed_dump_backs_off_and_resumes_where_it_stopped(self):
        self.answers.update({
            'Authentication/login': {'type': 'Login/success', 'data': {'player_id': 7}},
            'Authentication/selectCharacter': {'type': 'Authentication/characterSelected', 'data': {'tokenEmit': 'token'}},
            'Map/getVillagesByArea': {'type': 'System/error', 'data': {}},
        })
        with mock.patch('builtins.open', mock.mock_open()):
            dumper = self.dumper()
            dumper.start()
        requests = self.emitted('Map/getVillagesByArea')
        self.assertEqual(len(requests), len(LOGIN_ATTEMPTS))
        self.assertEqual({(r['data']['x'], r['data']['y']) for r in requests}, {(250, 250)})
        self.assertEqual(self.connections, [0.0, 26.0, 67.0, 138.0, 269.0, 520.0])
        self.assertLessEqual(self.clock.now, TIMEOUT)
        self.assertFalse(dumper.isFinished())

    def test_failed_save_commits_nothing_and_skips_the_world(self):
        self.answers.update({
            'Authentication/login': {'type': 'Login/success', 'data': {'player_id': 7}},
            'Authentication/selectCharacter': {'type': 'Authentication/characterSelected', 'data': {'tokenEmit': 'token'}},
            'Map/getVillagesByArea': self.area([]),
            'Ranking/getTribeRanking': {'type': 'Ranking/tribe', 'data': {'total': 0, 'offset': 0, 'ranking': []}},
            'Ranking/getCharacterRanking': {'type': 'Ranking/character', 'data': {'total': 0, 'offset': 0, 'ranking': []}},
        })
        with mock.patch('builtins.open', mock.mock_open()), mock.patch.object(WorldDumper.pgdb, 'connect') as connect:
            conn = connect.return_value
            #The world's totals are written, the tribes aren't
            conn.cursor.return_value.execute.side_effect = [None, WorldDumper.pgdb.OperationalError('broken write')]
            dumper = self.dumper()
            with self.assertRaises(WorldDumper.pgdb.OperationalError):
                dumper.start()
        conn.commit.assert_not_called()
        conn.close.assert_called_once_with()
        self.assertFalse(dumper.isFinished())
        self.assertEqual(self.connections, [0.0])
        self.assertLess(self.clock.now, TIMEOUT / 2)

    def test_rows_received_twice_are_saved_once(self):
        village = {'id': 1, 'name': 'v', 'character_id': 3, 'tribe_id': 2, 'x': 1, 'y': 1, 'points': 1, 'province_name': 'p'}
        ranked = {'name': 'n', 'tag': 't', 'members': 1, 'points': 1, 'bash_points_off': 0, 'bash_points_def': 0,
            'bash_points_total': 0, 'rank': 1, 'villages': 1, 'victory_points': 0, 'tribe_id': 2, 'character_id': 3}
        self.answers.update({
            'Authentication/login': {'type': 'Login/success', 'data': {'player_id': 7}},
            'Authentication/selectCharacter': {'type': 'Authentication/characterSelected', 'data': {'tokenEmit': 'token'}},
            'Map/getVillagesByArea': self.area([village, village]),
            'Ranking/getTribeRanking': {'type': 'Ranking/tribe', 'data': {'total': 2, 'offset': 0, 'ranking': [ranked, ranked]}},
            'Ranking/getCharacterRanking': {'type': 'Ranking/character', 'data': {'total': 2, 'offset': 0, 'ranking': [ranked, ranked]}},
        })
        with mock.patch('builtins.open', mock.mock_open()), mock.patch.object(WorldDumper.pgdb, 'connect') as connect:
            self.dumper().start()
        execute = connect.return_value.cursor.return_value.execute
        execute.assert_any_call(WorldDumper.update_world, (1, 1, 1, 'en1'))
        #The world, the tribes' reset and one row of each kind
        self.assertEqual(execute.call_count, 5)

    def test_repeated_answers_leave_nothing_out(self):
        #An unrelated message makes the dumper send its request again, so it's answered twice
        def interrupted(answer):
            seen = []
            def answers(msg):
                position = (msg['data'].get('x'), msg['data'].get('y'), msg['data'].get('offset'))
                if position in seen:
                    return answer(msg)
                seen.append(position)
                return [{'type': 'GameGuard/getInfo', 'data': {}}, answer(msg)]
            return answers
        def area(msg):
            (x, y) = msg['data']['x'], msg['data']['y']
            return self.area([{'id': 1000 * x + y, 'name': 'v', 'character_id': 3, 'tribe_id': 2, 'x': x, 'y': y,
                'points': 1, 'province_name': 'p'}])(msg)
        def ranking(type):
            def page(msg):
                offset = msg['data']['offset']
                return {'type': type, 'data': {'total': 450, 'offset': offset, 'ranking': [{
                    'character_id': id, 'tribe_id': id, 'name': 'n', 'tag': 't', 'members': 1, 'villages': 1, 'points': 1,
                    'bash_points_off': 0, 'bash_points_def': 0, 'bash_points_total': 0, 'rank': id, 'victory_points': 0,
                } for id in range(offset + 1, offset + 151)]}}
            return page
        self.answers.update({
            'Authentication/login': {'type': 'Login/success', 'data': {'player_id': 7}},
            'Authentication/selectCharacter': {'type': 'Authentication/characterSelected', 'data': {'tokenEmit': 'token'}},
            'Map/getVillagesByArea': interrupted(area),
            'Ranking/getTribeRanking': interrupted(ranking('Ranking/tribe')),
            'Ranking/getCharacterRanking': interrupted(ranking('Ranking/character')),
        })
        with mock.patch('builtins.open', mock.mock_open()), mock.patch.object(WorldDumper.pgdb, 'connect') as connect:
            dumper = self.dumper()
            dumper.start()
        self.assertTrue(dumper.isFinished())
        connect.return_value.cursor.return_value.execute.assert_any_call(WorldDumper.update_world, (450, 450, 100, 'en1'))

    def test_failed_player_ranking_resumes_at_its_page(self):
        def players(offset):
            return {'type': 'Ranking/character', 'data': {'total': 300, 'offset': offset, 'ranking': [{
                'character_id': id, 'name': 'p', 'tribe_id': None, 'villages': 1, 'points': 1,
                'bash_points_off': 0, 'bash_points_def': 0, 'bash_points_total': 0, 'rank': id, 'victory_points': 0,
            } for id in range(offset, offset + 150)]}}
        self.answers.update({
            'Authentication/login': {'type': 'Login/success', 'data': {'player_id': 7}},
            'Authentication/selectCharacter': {'type': 'Authentication/characterSelected', 'data': {'tokenEmit': 'token'}},
            'Map/getVillagesByArea': self.area([]),
            'Ranking/getTribeRanking': {'type': 'Ranking/tribe', 'data': {'total': 0, 'offset': 0, 'ranking': []}},
        })
        pages = iter([players(0), {'type': 'System/error', 'data': {}}, players(150)])
        def emit(event, msg):
            if msg['type'] == 'Ranking/getCharacterRanking':
                self.answers[msg['type']] = next(pages)
            self.emit(event, msg)
        self.sio.emit.side_effect = emit
        with mock.patch('builtins.open', mock.mock_open()), mock.patch.object(WorldDumper.pgdb, 'connect') as connect:
            dumper = self.dumper()
            dumper.start()
        self.assertEqual([r['data']['offset'] for r in self.emitted('Ranking/getCharacterRanking')], [0, 150, 150])
        self.assertEqual(len(self.emitted('Map/getVillagesByArea')), 100)
        self.assertTrue(dumper.isFinished())
        connect.return_value.commit.assert_called_once_with()
        connect.return_value.cursor.return_value.execute.assert_any_call(WorldDumper.update_world, (0, 300, 0, 'en1'))

    def test_unexpected_error_closes_the_connection(self):
        self.sio.emit.side_effect = OSError('broken emit')
        with self.assertRaises(OSError):
            self.dumper().start()
        self.assertEqual(self.sio.method_calls[-1], mock.call.disconnect())

    def test_outage_does_not_stop_later_worlds(self):
        self.down.update({'wss://en1.example.test', 'wss://en2.example.test'})
        accounts = {'en': {'username': 'user', 'password': 'pass'}}
        worlds = [('en1', 'en', 'en1.example.test'), ('en2', 'en', 'en2.example.test')]
        dumper_app.dump_worlds(worlds, accounts)
        self.assertEqual(self.connections, CONNECT_ATTEMPTS + [CONNECT_ATTEMPTS[-1] + t for t in CONNECT_ATTEMPTS])
        self.assertLessEqual(self.clock.now, 2 * TIMEOUT)

    def test_failed_world_does_not_stop_later_worlds(self):
        started = []
        def world_dumper(settings):
            if settings['world'] == 'en1':
                raise OSError('broken world')
            return mock.Mock(start=lambda: started.append(settings['world']))
        accounts = {'en': {'username': 'user', 'password': 'pass'}}
        worlds = [('en1', 'en', 'en1.example.test'), ('en2', 'en', 'en2.example.test')]
        with mock.patch.object(dumper_app, 'WorldDumper', world_dumper):
            dumper_app.dump_worlds(worlds, accounts)
        self.assertEqual(started, ['en2'])


class StalledHandshakeTest(unittest.TestCase):

    def test_connect_gives_up_on_a_silent_server(self):
        self.assertEqual(websocket.getdefaulttimeout(), 60.0)
        self.addCleanup(websocket.setdefaulttimeout, 60.0)
        websocket.setdefaulttimeout(0.2)
        #Accepts the TCP connection but never answers
        with socket.create_server(('127.0.0.1', 0)) as server, mock.patch('builtins.print'):
            self.assertFalse(tw2client.tw2Client().connect('ws://127.0.0.1:' + str(server.getsockname()[1])))


if __name__ == '__main__':
    unittest.main()
