<?php

namespace Tests\Feature\Services;

use App\Models\Conquer;
use App\Models\Player;
use App\Models\Tribe;
use App\Models\Village;
use App\Models\World;
use App\Services\PlayerService;
use Closure;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PlayerServiceTest extends ServiceTestCase
{
    private PlayerService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(PlayerService::class);
    }

    public function test_leaderboard_adds_yesterdays_max_of_the_pages_players(): void
    {
        $this->annGrows(self::WORLD);
        $this->bobGrows(self::WORLD);
        $details = fn (array $page) => collect($page['details'])->map(fn ($row) => [$row->id, $row->oldpoints])->all();

        $first = $this->service->leaderboard(self::WORLD, '', 1, 1);
        $second = $this->service->leaderboard(self::WORLD, '', 2, 1);

        // Up to the 10th, without today's dump
        $this->assertPage($first, 2, 'id', [10], ['details']);
        $this->assertSame([[10, 300]], $details($first));
        $this->assertPage($second, 2, 'id', [11], ['details']);
        $this->assertSame([[11, 50]], $details($second));
    }

    public function test_leaderboard_of_a_finished_world_compares_with_the_day_before_it_ended(): void
    {
        $this->travelTo('2026-03-01 09:00:00');
        $this->annGrows(self::WORLD);
        World::where('wid', self::WORLD)->update(['finished' => true, 'end' => '2026-01-11']);

        $page = $this->service->leaderboard(self::WORLD, '', 1, 1);

        $this->assertSame(300, $page['details'][0]->oldpoints);
    }

    public function test_overview_adds_the_tribe_changes_the_conquers_and_the_graphs(): void
    {
        // The graphs end at the last dump the player was in, however long ago it was
        $this->travelTo('2026-03-01 09:00:00');
        $this->annGrows(self::WORLD);
        $this->bobGrows(self::WORLD);
        $this->annTakesFromBobAndLosesToCid(self::WORLD);

        // The world went on after Ann left it
        Player::factory()->create(['wid' => self::WORLD, 'timestamp' => '2026-02-20 12:00:00']);

        $overview = $this->service->overview(self::WORLD, 10);

        $this->assertSame(['details', 'graphs_data'], array_keys($overview));
        $this->assertSame('Ann', $overview['details']->name);
        $this->assertSame(1, $overview['details']->tchanges);
        $this->assertSame(['losses' => 1, 'gains' => 2], $overview['details']->conquers);
        $this->assertSame(['general', 'villages'], array_keys($overview['graphs_data']));
        // Hourly for the 3 days up to the last dump, on the 11th at 12:00
        $general = collect($this->arrays($overview['graphs_data']['general']));
        $this->assertCount(72, $general);
        $this->assertSame(['2026-01-08 13:00:00', 100], [$general->first()['timestamp'], $general->first()['points']]);
        $this->assertSame(['2026-01-11 12:00:00', 400], [$general->last()['timestamp'], $general->last()['points']]);
        // The midnights since Ann's first dump, and the one that ends the last dump's day
        $this->assertSame([
            ['villages' => 1, 'timestamp' => '2026-01-09 00:00:00'],
            ['villages' => 2, 'timestamp' => '2026-01-10 00:00:00'],
            ['villages' => 3, 'timestamp' => '2026-01-11 00:00:00'],
            ['villages' => 4, 'timestamp' => '2026-01-12 00:00:00'],
        ], $this->arrays($overview['graphs_data']['villages']));
    }

    /**
     * @param Closure(PlayerService): mixed $lookup A lookup of an id world zz1 does not have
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
            'overview' => [fn (PlayerService $service) => $service->overview(self::WORLD, 99)],
            'name' => [fn (PlayerService $service) => $service->name(self::WORLD, 99)],
        ];
    }

    public function test_history_returns_the_page(): void
    {
        $this->annGrows(self::WORLD);

        // The page of 2 also carries the first row of the next
        $this->assertPage($this->service->history(self::WORLD, 10, 1, 2), 4, 'timestamp', ['2026-01-11 12:00:00', '2026-01-10 12:00:00', '2026-01-09 12:00:00']);
    }

    /**
     * @param string $show The conquers to show
     * @param array $villages Ids of the villages of the conquers shown
     */
    #[DataProvider('shows')]
    public function test_conquers_returns_the_page_under_the_shown_conquers(string $show, array $villages): void
    {
        $this->annGrows(self::WORLD);
        $this->bobGrows(self::WORLD);
        $this->annTakesFromBobAndLosesToCid(self::WORLD);

        $conquers = $this->service->conquers(self::WORLD, 10, $show, '', 1, 10);

        $this->assertSame([$show], array_keys($conquers));
        $this->assertPage($conquers[$show], count($villages), 'vid', $villages);
    }

    public static function shows(): array
    {
        return [
            'all' => ['all', [101, 100, 102]],
            'losses' => ['losses', [101]],
            'gains' => ['gains', [100, 102]],
        ];
    }

    public function test_villages_returns_the_page(): void
    {
        $this->annGrows(self::WORLD);
        $this->bobGrows(self::WORLD);
        $this->annTakesFromBobAndLosesToCid(self::WORLD);

        $this->assertPage($this->service->villages(self::WORLD, 10, '', 1, 10), 2, 'id', [100, 102]);
        $this->assertPage($this->service->villages(self::WORLD, 10, 'tow', 1, 10), 1, 'id', [102]);
    }

    public function test_changes_returns_the_page(): void
    {
        $this->annGrows(self::WORLD);

        $this->assertPage($this->service->changes(self::WORLD, 10, 1, 10), 1, 'nexttid', [1]);
    }

    /**
     * @param string $spec The stats to return
     * @param array $row The counterpart and the count of the only row
     */
    #[DataProvider('specs')]
    public function test_stats_returns_the_stats_under_the_spec(string $spec, array $row): void
    {
        $this->annGrows(self::WORLD);
        $this->bobGrows(self::WORLD);
        $this->annTakesFromBobAndLosesToCid(self::WORLD);

        $stats = $this->service->stats(self::WORLD, 10, $spec);

        $this->assertSame([$spec], array_keys($stats));
        $this->assertSame([$row], $this->arrays($stats[$spec]));
    }

    public static function specs(): array
    {
        return [
            'gains vs tribes' => ['gvt', ['num' => 1, 'id' => 2, 'name' => 'Beta', 'gains' => 2]],
            'losses vs tribes' => ['lvt', ['num' => 1, 'id' => 3, 'name' => 'Gamma', 'losses' => 1]],
            'gains vs players' => ['gvp', ['num' => 1, 'id' => 11, 'name' => 'Bob', 'gains' => 2]],
            'losses vs players' => ['lvp', ['num' => 1, 'id' => 12, 'name' => 'Cid', 'losses' => 1]],
        ];
    }

    public function test_stats_returns_the_number_of_barbarians(): void
    {
        $this->annGrows(self::WORLD);
        Conquer::factory()->create(['wid' => self::WORLD, 'prevpid' => 0, 'prevtid' => 0, 'nextpid' => 10, 'nexttid' => 1]);

        $this->assertSame(['barbarians' => 1], $this->service->stats(self::WORLD, 10, 'barbarians'));
    }

    public function test_name_returns_the_name(): void
    {
        $this->annGrows(self::WORLD);

        $this->assertSame('Ann', $this->service->name(self::WORLD, 10));
    }

    /**
     * @param Closure(PlayerService): mixed $call A call on world zz1
     */
    #[DataProvider('calls')]
    public function test_ignores_other_worlds(Closure $call): void
    {
        $this->annGrows(self::WORLD);
        $this->bobGrows(self::WORLD);
        $this->annTakesFromBobAndLosesToCid(self::WORLD);
        $expected = $call($this->service);

        // The same ids in zz0, with other values. Its partitions come before zz1's,
        // so a query without the world filter finds its rows first.
        World::factory()->create(['wid' => 'zz0']);
        $this->annGrows('zz0');
        $this->bobGrows('zz0');
        $this->annTakesFromBobAndLosesToCid('zz0');
        Player::where('wid', 'zz0')->where('id', '<>', 0)->update(['name' => DB::raw("'Z' || name"), 'points' => 900, 'timestamp' => '2026-01-11 13:00:00']);
        Village::where('wid', 'zz0')->update(['points' => 900]);

        $this->assertEquals($expected, $call($this->service));
    }

    public static function calls(): array
    {
        return [
            'leaderboard' => [fn (PlayerService $service) => $service->leaderboard(self::WORLD, '', 1, 10)],
            'overview' => [fn (PlayerService $service) => $service->overview(self::WORLD, 10)],
            'history' => [fn (PlayerService $service) => $service->history(self::WORLD, 10, 1, 10)],
            'conquers' => [fn (PlayerService $service) => $service->conquers(self::WORLD, 10, 'all', '', 1, 10)],
            'villages' => [fn (PlayerService $service) => $service->villages(self::WORLD, 10, '', 1, 10)],
            'changes' => [fn (PlayerService $service) => $service->changes(self::WORLD, 10, 1, 10)],
            'stats' => [fn (PlayerService $service) => $service->stats(self::WORLD, 10, 'gvp')],
            'name' => [fn (PlayerService $service) => $service->name(self::WORLD, 10)],
        ];
    }

    /**
     * Ann (10) appears on the 8th at 12:00 with 1 village and 100 points, joins Alpha (1)
     * on the 9th, passes to rank 1 on the 10th and grows again today, the 11th
     * @param string $world Name of the world
     */
    private function annGrows(string $world): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 1, 'name' => 'Alpha']);
        Player::factory()->create(['wid' => $world, 'id' => 10, 'name' => 'Ann', 'tid' => 0, 'villages' => 1, 'points' => 100, 'rankno' => 2, 'timestamp' => '2026-01-08 12:00:00']);
        Player::where('wid', $world)->where('id', 10)->update(['tid' => 1, 'villages' => 2, 'points' => 200, 'timestamp' => '2026-01-09 12:00:00']);
        Player::where('wid', $world)->where('id', 10)->update(['villages' => 3, 'points' => 300, 'rankno' => 1, 'timestamp' => '2026-01-10 12:00:00']);
        Player::where('wid', $world)->where('id', 10)->update(['villages' => 4, 'points' => 400, 'timestamp' => '2026-01-11 12:00:00']);
    }

    /**
     * Bob (11), ranked 2 with no tribe, has 50 points on the 10th and 80 today
     * @param string $world Name of the world
     */
    private function bobGrows(string $world): void
    {
        Player::factory()->create(['wid' => $world, 'id' => 11, 'name' => 'Bob', 'tid' => 0, 'points' => 50, 'rankno' => 2, 'timestamp' => '2026-01-10 06:00:00']);
        Player::where('wid', $world)->where('id', 11)->update(['points' => 80, 'timestamp' => '2026-01-11 12:00:00']);
    }

    /**
     * Ann (10) of Alpha (1) takes Tower (102) and Fort (100) from Bob (11) of Beta (2)
     * on the 9th and the 10th, and Cid (12) of Gamma (3) takes Keep (101) from her later
     * on the 10th. Needs annGrows() and bobGrows() for Ann, Alpha and Bob.
     * @param string $world Name of the world
     */
    private function annTakesFromBobAndLosesToCid(string $world): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 2, 'name' => 'Beta']);
        Tribe::factory()->create(['wid' => $world, 'id' => 3, 'name' => 'Gamma']);
        Player::factory()->create(['wid' => $world, 'id' => 12, 'name' => 'Cid', 'tid' => 3]);

        $bob = ['prevpid' => 11, 'prevtid' => 2, 'nextpid' => 10, 'nexttid' => 1];
        Village::factory(['wid' => $world, 'id' => 100, 'name' => 'Fort', 'pid' => 10, 'tid' => 1])
            ->withConquers(Conquer::factory([...$bob, 'name' => 'Fort', 'timestamp' => '2026-01-10 12:00:00']))
            ->create();
        Village::factory(['wid' => $world, 'id' => 101, 'name' => 'Keep', 'pid' => 12, 'tid' => 3])
            ->withConquers(Conquer::factory(['name' => 'Keep', 'prevpid' => 10, 'prevtid' => 1, 'nextpid' => 12, 'nexttid' => 3, 'timestamp' => '2026-01-10 13:00:00']))
            ->create();
        Village::factory(['wid' => $world, 'id' => 102, 'name' => 'Tower', 'pid' => 10, 'tid' => 1])
            ->withConquers(Conquer::factory([...$bob, 'name' => 'Tower', 'timestamp' => '2026-01-09 12:00:00']))
            ->create();
    }
}
