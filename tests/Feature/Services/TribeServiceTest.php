<?php

namespace Tests\Feature\Services;

use App\Models\Conquer;
use App\Models\Player;
use App\Models\Tribe;
use App\Models\Village;
use App\Models\World;
use App\Services\TribeService;
use Closure;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TribeServiceTest extends ServiceTestCase
{
    private TribeService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(TribeService::class);
    }

    public function test_leaderboard_adds_yesterdays_max_of_the_pages_tribes(): void
    {
        $this->alphaGrows(self::WORLD);
        $this->betaGrows(self::WORLD);
        $details = fn (array $page) => collect($page['details'])->map(fn ($row) => [$row->id, $row->oldpoints])->all();

        $first = $this->service->leaderboard(self::WORLD, '', 1, 1);
        $second = $this->service->leaderboard(self::WORLD, '', 2, 1);

        // Up to the 10th, without today's dump
        $this->assertPage($first, 2, 'id', [1], ['details']);
        $this->assertSame([[1, 300]], $details($first));
        $this->assertPage($second, 2, 'id', [2], ['details']);
        $this->assertSame([[2, 50]], $details($second));
    }

    public function test_overview_adds_the_member_changes_the_conquers_and_the_graphs(): void
    {
        // The graphs end at the last dump the tribe was in, however long ago it was
        $this->travelTo('2026-03-01 09:00:00');
        $this->alphaGrows(self::WORLD);
        $this->betaGrows(self::WORLD);
        $this->membersGrow(self::WORLD);
        $this->alphaTradesVillages(self::WORLD);

        $overview = $this->service->overview(self::WORLD, 1);

        $this->assertSame(['details', 'graphs_data'], array_keys($overview));
        $this->assertSame('Alpha', $overview['details']->name);
        // Ann, Bob and Cid joining, and Cid leaving
        $this->assertSame(4, $overview['details']->tchanges);
        // All the conquers counts the one inside Alpha once
        $this->assertSame(['all' => 6, 'losses' => 3, 'gains' => 4, 'internals' => 1], $overview['details']->conquers);
        $this->assertSame(['general', 'villages'], array_keys($overview['graphs_data']));
        // Hourly for the 3 days up to the last dump, on the 11th at 12:00
        $general = collect($this->arrays($overview['graphs_data']['general']));
        $this->assertCount(72, $general);
        $this->assertSame(['2026-01-08 13:00:00', 100], [$general->first()['timestamp'], $general->first()['points']]);
        $this->assertSame(['2026-01-11 12:00:00', 400], [$general->last()['timestamp'], $general->last()['points']]);
        // The midnights since Alpha's first dump, and the one that ends the last dump's day
        $this->assertSame([
            ['villages' => 1, 'timestamp' => '2026-01-09 00:00:00'],
            ['villages' => 2, 'timestamp' => '2026-01-10 00:00:00'],
            ['villages' => 3, 'timestamp' => '2026-01-11 00:00:00'],
            ['villages' => 4, 'timestamp' => '2026-01-12 00:00:00'],
        ], $this->arrays($overview['graphs_data']['villages']));
    }

    /**
     * @param Closure(TribeService): mixed $lookup A lookup of an id world zz1 does not have
     */
    #[DataProvider('lookups')]
    public function test_lookups_answer_404_for_an_unknown_id(Closure $lookup): void
    {
        $this->expectException(NotFoundHttpException::class);
        $lookup($this->service);
    }

    public static function lookups(): array
    {
        return [
            'overview' => [fn (TribeService $service) => $service->overview(self::WORLD, 99)],
            'name' => [fn (TribeService $service) => $service->name(self::WORLD, 99)],
        ];
    }

    public function test_history_returns_the_page(): void
    {
        $this->alphaGrows(self::WORLD);

        // The page of 2 also carries the first row of the next
        $this->assertPage($this->service->history(self::WORLD, 1, 1, 2), 4, 'timestamp', ['2026-01-11 12:00:00', '2026-01-10 12:00:00', '2026-01-09 12:00:00']);
    }

    /**
     * @param string $show The conquers to show
     * @param array $villages Ids of the villages of the conquers shown
     */
    #[DataProvider('shows')]
    public function test_conquers_returns_the_page_under_the_shown_conquers(string $show, array $villages): void
    {
        $this->alphaGrows(self::WORLD);
        $this->betaGrows(self::WORLD);
        $this->membersGrow(self::WORLD);
        $this->alphaTradesVillages(self::WORLD);

        $conquers = $this->service->conquers(self::WORLD, 1, $show, '', 1, 10);

        $this->assertSame([$show], array_keys($conquers));
        $this->assertPage($conquers[$show], count($villages), 'vid', $villages);
    }

    public static function shows(): array
    {
        return [
            'all' => ['all', [103, 104, 101, 102, 100, 105]],
            'losses' => ['losses', [103, 104, 101]],
            'gains' => ['gains', [103, 102, 100, 105]],
            'internals' => ['internals', [103]],
        ];
    }

    public function test_members_adds_yesterdays_max_of_the_pages_members(): void
    {
        $this->alphaGrows(self::WORLD);
        $this->betaGrows(self::WORLD);
        $this->membersGrow(self::WORLD);
        $details = fn (array $page) => collect($page['details'])->map(fn ($row) => [$row->id, $row->oldpoints])->all();

        $first = $this->service->members(self::WORLD, 1, '', 1, 1);
        $second = $this->service->members(self::WORLD, 1, '', 2, 1);

        // Up to the 10th, without today's dump
        $this->assertPage($first, 2, 'id', [10], ['details']);
        $this->assertSame([[10, 300]], $details($first));
        $this->assertPage($second, 2, 'id', [11], ['details']);
        $this->assertSame([[11, 50]], $details($second));
    }

    public function test_villages_returns_the_page(): void
    {
        $this->alphaGrows(self::WORLD);
        $this->betaGrows(self::WORLD);
        $this->membersGrow(self::WORLD);
        $this->alphaTradesVillages(self::WORLD);

        $this->assertPage($this->service->villages(self::WORLD, 1, '', 1, 10), 4, 'id', [100, 102, 103, 105]);
        $this->assertPage($this->service->villages(self::WORLD, 1, 'tow', 1, 10), 1, 'id', [102]);
    }

    public function test_changes_returns_the_page(): void
    {
        $this->alphaGrows(self::WORLD);
        $this->betaGrows(self::WORLD);
        $this->membersGrow(self::WORLD);

        $this->assertPage($this->service->changes(self::WORLD, 1, 1, 10), 4, 'pid', [12, 11, 10, 12]);
    }

    /**
     * @param string $spec The stats to return
     * @param array $rows The counterparts and their counts
     */
    #[DataProvider('specs')]
    public function test_stats_returns_the_stats_under_the_spec(string $spec, array $rows): void
    {
        $this->alphaGrows(self::WORLD);
        $this->betaGrows(self::WORLD);
        $this->membersGrow(self::WORLD);
        $this->alphaTradesVillages(self::WORLD);

        $stats = $this->service->stats(self::WORLD, 1, $spec);

        $this->assertSame([$spec], array_keys($stats));
        $this->assertSame($rows, $this->arrays($stats[$spec]));
    }

    public static function specs(): array
    {
        return [
            'gains vs tribes' => ['gvt', [['num' => 1, 'id' => 2, 'name' => 'Beta', 'gains' => 3], ['num' => 2, 'id' => 1, 'name' => 'Alpha', 'gains' => 1]]],
            'losses vs tribes' => ['lvt', [['num' => 1, 'id' => 3, 'name' => 'Gamma', 'losses' => 2], ['num' => 2, 'id' => 1, 'name' => 'Alpha', 'losses' => 1]]],
            'gains vs players' => ['gvp', [['num' => 1, 'id' => 13, 'name' => 'Dan', 'gains' => 3], ['num' => 2, 'id' => 11, 'name' => 'Bob', 'gains' => 1]]],
            'losses vs players' => ['lvp', [['num' => 1, 'id' => 12, 'name' => 'Cid', 'losses' => 2], ['num' => 2, 'id' => 10, 'name' => 'Ann', 'losses' => 1]]],
        ];
    }

    public function test_stats_returns_the_number_of_barbarians(): void
    {
        $this->alphaGrows(self::WORLD);
        Conquer::factory()->create(['wid' => self::WORLD, 'prevpid' => 0, 'prevtid' => 0, 'nextpid' => 0, 'nexttid' => 1]);

        $this->assertSame(['barbarians' => 1], $this->service->stats(self::WORLD, 1, 'barbarians'));
    }

    public function test_name_returns_the_name(): void
    {
        $this->alphaGrows(self::WORLD);

        $this->assertSame('Alpha', $this->service->name(self::WORLD, 1));
    }

    /**
     * @param Closure(TribeService): mixed $call A call on world zz1
     */
    #[DataProvider('calls')]
    public function test_ignores_other_worlds(Closure $call): void
    {
        $this->alphaGrows(self::WORLD);
        $this->betaGrows(self::WORLD);
        $this->membersGrow(self::WORLD);
        $this->alphaTradesVillages(self::WORLD);
        $expected = $call($this->service);

        // The same ids in zz0, with other values. Its partitions come before zz1's,
        // so a query without the world filter finds its rows first.
        World::factory()->create(['wid' => 'zz0']);
        $this->alphaGrows('zz0');
        $this->betaGrows('zz0');
        $this->membersGrow('zz0');
        $this->alphaTradesVillages('zz0');
        Tribe::where('wid', 'zz0')->where('id', '<>', 0)->update(['name' => DB::raw("'Z' || name"), 'points' => 900, 'timestamp' => '2026-01-11 13:00:00']);
        Player::where('wid', 'zz0')->where('id', '<>', 0)->update(['name' => DB::raw("'Z' || name"), 'points' => 900, 'timestamp' => '2026-01-11 13:00:00']);
        Village::where('wid', 'zz0')->update(['points' => 900]);

        $this->assertEquals($expected, $call($this->service));
    }

    public static function calls(): array
    {
        return [
            'leaderboard' => [fn (TribeService $service) => $service->leaderboard(self::WORLD, '', 1, 10)],
            'overview' => [fn (TribeService $service) => $service->overview(self::WORLD, 1)],
            'history' => [fn (TribeService $service) => $service->history(self::WORLD, 1, 1, 10)],
            'conquers' => [fn (TribeService $service) => $service->conquers(self::WORLD, 1, 'all', '', 1, 10)],
            'members' => [fn (TribeService $service) => $service->members(self::WORLD, 1, '', 1, 10)],
            'villages' => [fn (TribeService $service) => $service->villages(self::WORLD, 1, '', 1, 10)],
            'changes' => [fn (TribeService $service) => $service->changes(self::WORLD, 1, 1, 10)],
            'stats' => [fn (TribeService $service) => $service->stats(self::WORLD, 1, 'gvp')],
            'name' => [fn (TribeService $service) => $service->name(self::WORLD, 1)],
        ];
    }

    /**
     * Alpha (1) appears on the 8th at 12:00 with 1 village and 100 points, grows on the
     * 9th, passes to rank 1 on the 10th and grows again today, the 11th
     * @param string $world Name of the world
     */
    private function alphaGrows(string $world): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 1, 'name' => 'Alpha', 'villages' => 1, 'points' => 100, 'rankno' => 2, 'timestamp' => '2026-01-08 12:00:00']);
        Tribe::where('wid', $world)->where('id', 1)->update(['villages' => 2, 'points' => 200, 'timestamp' => '2026-01-09 12:00:00']);
        Tribe::where('wid', $world)->where('id', 1)->update(['villages' => 3, 'points' => 300, 'rankno' => 1, 'timestamp' => '2026-01-10 12:00:00']);
        Tribe::where('wid', $world)->where('id', 1)->update(['villages' => 4, 'points' => 400, 'timestamp' => '2026-01-11 12:00:00']);
    }

    /**
     * Beta (2), ranked 2, has 50 points on the 10th and 80 today
     * @param string $world Name of the world
     */
    private function betaGrows(string $world): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 2, 'name' => 'Beta', 'points' => 50, 'rankno' => 2, 'timestamp' => '2026-01-10 06:00:00']);
        Tribe::where('wid', $world)->where('id', 2)->update(['points' => 80, 'timestamp' => '2026-01-11 12:00:00']);
    }

    /**
     * Ann (10) and Bob (11) join Alpha on the 10th at 06:00 and 07:00 with 300 and 50
     * points, and have 400 and 80 today. Cid (12) joins Alpha on the 9th and leaves it
     * for Gamma (3) on the 10th at 12:00. Dan (13) is in Beta.
     * Needs alphaGrows() and betaGrows() for Alpha and Beta.
     * @param string $world Name of the world
     */
    private function membersGrow(string $world): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 3, 'name' => 'Gamma', 'rankno' => 3]);
        foreach ([10 => ['Ann', 1, 300, 400, '06'], 11 => ['Bob', 2, 50, 80, '07']] as $id => [$name, $rank, $yesterday, $today, $hour]) {
            Player::factory()->create(['wid' => $world, 'id' => $id, 'name' => $name, 'tid' => 1, 'points' => $yesterday, 'rankno' => $rank, 'timestamp' => "2026-01-10 $hour:00:00"]);
            Player::where('wid', $world)->where('id', $id)->update(['points' => $today, 'timestamp' => '2026-01-11 12:00:00']);
        }
        Player::factory()->create(['wid' => $world, 'id' => 12, 'name' => 'Cid', 'tid' => 1, 'rankno' => 3, 'timestamp' => '2026-01-09 12:00:00']);
        Player::where('wid', $world)->where('id', 12)->update(['tid' => 3, 'timestamp' => '2026-01-10 12:00:00']);
        Player::factory()->create(['wid' => $world, 'id' => 13, 'name' => 'Dan', 'tid' => 2, 'rankno' => 4]);
    }

    /**
     * Alpha gains Wall (105), Fort (100) and Tower (102) from Dan (13) of Beta (2), Cid (12)
     * of Gamma (3) takes Keep (101) and Hut (104) from Bob (11), and Ann (10) takes Camp
     * (103) from Bob inside Alpha, in that order from the 8th to the 10th.
     * Needs membersGrow() for the players and tribes.
     * @param string $world Name of the world
     */
    private function alphaTradesVillages(string $world): void
    {
        $conquers = [
            105 => ['Wall', 13, 2, 10, 1, '2026-01-08 12:00:00'],
            100 => ['Fort', 13, 2, 10, 1, '2026-01-09 12:00:00'],
            102 => ['Tower', 13, 2, 11, 1, '2026-01-10 10:00:00'],
            101 => ['Keep', 11, 1, 12, 3, '2026-01-10 11:00:00'],
            104 => ['Hut', 11, 1, 12, 3, '2026-01-10 12:00:00'],
            103 => ['Camp', 11, 1, 10, 1, '2026-01-10 13:00:00'],
        ];
        foreach ($conquers as $id => [$name, $prevpid, $prevtid, $nextpid, $nexttid, $timestamp]) {
            Village::factory(['wid' => $world, 'id' => $id, 'name' => $name, 'pid' => $nextpid, 'tid' => $nexttid])
                ->withConquers(Conquer::factory(compact('name', 'prevpid', 'prevtid', 'nextpid', 'nexttid', 'timestamp')))
                ->create();
        }
    }
}
