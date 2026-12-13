'''Outage and timeout handling, with a fake clock and no network
'''
import importlib.util
import os
import time
import types
import unittest
from unittest import mock

import socketio

import tw2client
import WorldDumper
from WorldDumper import TIMEOUT

dumper_app_spec = importlib.util.spec_from_file_location(
    'dumper_app', os.path.join(os.path.dirname(__file__), '..', 'dumper-app.py'))
dumper_app = importlib.util.module_from_spec(dumper_app_spec)
dumper_app_spec.loader.exec_module(dumper_app)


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

    def connect(self, url, **kwargs):
        self.connections.append((url, self.clock.now))
        if url in self.down:
            raise socketio.exceptions.ConnectionError('Connection error')

    def dumper(self, world='en1'):
        return WorldDumper.WorldDumper({
            'server': 'wss://' + world + '.example.test',
            'token': '',
            'name': 'user',
            'pass': 'pass',
            'world': world,
        })

    def logins(self):
        return [c for c in self.sio.emit.call_args_list if c.args[1]['type'] == 'Authentication/login']

    def test_constructor_does_not_connect(self):
        self.down.add('wss://en1.example.test')
        self.dumper()
        self.assertEqual(self.connections, [])
        self.assertEqual(self.clock.now, 0.0)

    def test_outage_gives_up_at_the_deadline(self):
        self.down.add('wss://en1.example.test')
        dumper = self.dumper()
        dumper.start()
        self.assertEqual(self.clock.now, TIMEOUT)
        self.assertEqual(len(self.connections), TIMEOUT / 60.0)
        self.assertEqual(self.logins(), [])
        self.assertFalse(dumper.isFinished())

    def test_retry_sleep_stops_at_the_deadline(self):
        self.down.add('wss://en1.example.test')
        client = tw2client.tw2Client()
        self.assertFalse(client.connect('wss://en1.example.test', 90.0))
        self.assertEqual(self.clock.now, 90.0)
        self.assertEqual([at for (_, at) in self.connections], [0.0, 60.0])

    def test_logs_in_once_the_server_is_back(self):
        failures = iter(range(3))
        def connect(url, **kwargs):
            self.connections.append((url, self.clock.now))
            if next(failures, None) is not None:
                raise socketio.exceptions.ConnectionError('Connection error')
        self.sio.connect.side_effect = connect
        self.dumper().start()
        self.assertEqual(self.logins()[0].args[1]['data']['name'], 'user')
        self.assertEqual([at for (_, at) in self.connections[:4]], [0.0, 60.0, 120.0, 180.0])

    def test_unanswered_login_gives_up_at_the_deadline(self):
        dumper = self.dumper()
        dumper.start()
        self.assertGreaterEqual(self.clock.now, TIMEOUT)
        self.assertLessEqual(self.clock.now, TIMEOUT + 10.0)
        self.assertGreater(len(self.logins()), 1)
        self.assertFalse(dumper.isFinished())
        self.assertEqual(self.sio.method_calls[-1], mock.call.disconnect())

    def test_outage_does_not_stop_later_worlds(self):
        self.down.update({'wss://en1.example.test', 'wss://en2.example.test'})
        accounts = {'en': {'username': 'user', 'password': 'pass'}}
        worlds = [('en1', 'en', 'en1.example.test'), ('en2', 'en', 'en2.example.test')]
        dumper_app.dump_worlds(worlds, accounts)
        urls = [url for (url, _) in self.connections]
        self.assertEqual(urls.count('wss://en1.example.test'), TIMEOUT / 60.0)
        self.assertEqual(urls.count('wss://en2.example.test'), TIMEOUT / 60.0)
        self.assertEqual(self.clock.now, 2 * TIMEOUT)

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


if __name__ == '__main__':
    unittest.main()
