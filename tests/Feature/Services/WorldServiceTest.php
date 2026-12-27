<?php

namespace Tests\Feature\Services;

use App\Models\Conquer;
use App\Models\Player;
use App\Models\PlayerHistory;
use App\Models\Tribe;
use App\Models\TribeHistory;
use App\Models\Village;
use App\Models\World;
use App\Services\WorldService;
use Closure;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

class WorldServiceTest extends ServiceTestCase
{
    private WorldService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(WorldService::class);
    }

    public function test_directory_adds_the_active_players(): void
    {
        World::factory()->create(['wid' => 'zz0']);
        Player::factory()->create(['wid' => self::WORLD, 'points' => 10]);

        $active = array_column($this->service->directory(), 'active', 'wid');

        $this->assertSame(1, $active[self::WORLD]);
        $this->assertNull($active['zz0']);
    }

    public function test_overview_holds_the_world(): void
    {
        World::where('wid', self::WORLD)->update(['tribes' => 3]);

        $overview = $this->service->overview(self::WORLD);

        $this->assertSame(['world'], array_keys($overview));
        $this->assertSame(3, $overview['world']->tribes);
    }

    public function test_tribes_holds_the_top5_their_ranks_of_the_past_7_days_and_how_many_villages_the_top10_tribes_hold(): void
    {
        // The graphs end at the world's last update, however long ago it was
        $this->travelTo('2026-03-01 09:00:00');
        $this->alphaLeads(self::WORLD);

        $tribes = $this->service->tribes(self::WORLD);

        $this->assertSame(['top5', 'history', 'count'], array_keys($tribes));
        $this->assertSame([1, 2, 3], $tribes['top5']->pluck('id')->all());
        // Gamma (3) too, whose rank isn't among the first 5
        $this->assertSame([1, 2, 3], $tribes['history']->pluck('id')->unique()->sort()->values()->all());
        $this->assertWeek($tribes['history'], 1);
        $this->assertSame(3, $tribes['count']);
    }

    public function test_players_holds_the_top5_their_ranks_of_the_past_7_days_and_how_many_villages_the_top10_tribes_hold(): void
    {
        // The graphs end at the world's last update, however long ago it was
        $this->travelTo('2026-03-01 09:00:00');
        $this->alphaLeads(self::WORLD);

        $players = $this->service->players(self::WORLD);

        $this->assertSame(['top5', 'history', 'count'], array_keys($players));
        $this->assertSame([10, 11, 12], $players['top5']->pluck('id')->all());
        $this->assertSame([10, 11, 12], $players['history']->pluck('id')->unique()->sort()->values()->all());
        $this->assertWeek($players['history'], 10);
        // How many villages the top 10 tribes hold, as for tribes: Dan's is left out
        $this->assertSame(3, $players['count']);
    }

    public function test_villages_holds_the_latest_5_conquers(): void
    {
        $this->cidTakesSixVillages(self::WORLD);

        $villages = $this->service->villages(self::WORLD);

        $this->assertSame(['top5'], array_keys($villages));
        $this->assertSame([106, 105, 104, 103, 102], $villages['top5']->pluck('vid')->all());
    }

    public function test_name_returns_the_name(): void
    {
        World::where('wid', self::WORLD)->update(['name' => 'Alpha']);

        $this->assertSame('Alpha', $this->service->name(self::WORLD));
    }

    /**
     * @param Closure(WorldService): mixed $call A call on world zz1
     */
    #[DataProvider('calls')]
    public function test_ignores_other_worlds(Closure $call): void
    {
        $this->alphaLeads(self::WORLD);
        $this->cidTakesSixVillages(self::WORLD);
        $expected = $call($this->service);

        // The same ids in zz0, with other values. Its partitions come before zz1's,
        // so a query without the world filter finds its rows first.
        World::factory()->create(['wid' => 'zz0']);
        $this->alphaLeads('zz0');
        $this->cidTakesSixVillages('zz0');
        Tribe::where('wid', 'zz0')->where('id', '<>', 0)->update(['name' => DB::raw("'Z' || name"), 'rankno' => 1]);
        Player::where('wid', 'zz0')->where('id', '<>', 0)->update(['name' => DB::raw("'Z' || name"), 'rankno' => 1, 'timestamp' => '2026-01-11 12:00:00']);
        Village::factory()->create(['wid' => 'zz0', 'tid' => 2]);

        $this->assertEquals($expected, $call($this->service));
    }

    public static function calls(): array
    {
        return [
            'overview' => [fn (WorldService $service) => $service->overview(self::WORLD)],
            'tribes' => [fn (WorldService $service) => $service->tribes(self::WORLD)],
            'players' => [fn (WorldService $service) => $service->players(self::WORLD)],
            'villages' => [fn (WorldService $service) => $service->villages(self::WORLD)],
            'name' => [fn (WorldService $service) => $service->name(self::WORLD)],
        ];
    }

    /**
     * Checks Alpha's or Ann's ranks in a rank history: hourly for the 7 days up
     * to the last dump, on the 10th at 12:00, where rank 2 passes to rank 1
     * @param iterable $history The ranks, by time
     * @param int $id Alpha's or Ann's id
     */
    private function assertWeek(iterable $history, int $id): void
    {
        $rows = collect($this->arrays($history))->where('id', $id)->values();

        $this->assertCount(168, $rows);
        $this->assertSame(['id' => $id, 'rankno' => 2, 'timestamp' => '2026-01-03 13:00:00'], $rows->first());
        $this->assertSame(['id' => $id, 'rankno' => 1, 'timestamp' => '2026-01-10 12:00:00'], $rows->last());
    }

    /**
     * Alpha (1), with Ann (10), passes Beta (2), with Bob (11), on the 10th at 12:00,
     * after a week at rank 2 since the 3rd. Alpha holds 2 villages, Beta 1, Gamma (3),
     * ranked 11, 1, and Dan (12), ranked 3 with no tribe, 1
     * @param string $world Name of the world
     */
    private function alphaLeads(string $world): void
    {
        Tribe::factory(['wid' => $world, 'id' => 1, 'name' => 'Alpha', 'rankno' => 1])
            ->withHistory(TribeHistory::factory(['rankno' => 2, 'timestamp' => '2026-01-03 12:00:00']))
            ->create();
        Tribe::factory()->create(['wid' => $world, 'id' => 2, 'name' => 'Beta', 'rankno' => 2]);
        Tribe::factory()->create(['wid' => $world, 'id' => 3, 'name' => 'Gamma', 'rankno' => 11]);
        Player::factory(['wid' => $world, 'id' => 10, 'name' => 'Ann', 'tid' => 1, 'rankno' => 1])
            ->withHistory(PlayerHistory::factory(['tid' => 1, 'rankno' => 2, 'timestamp' => '2026-01-03 12:00:00']))
            ->create();
        Player::factory()->create(['wid' => $world, 'id' => 11, 'name' => 'Bob', 'tid' => 2, 'rankno' => 2]);
        Player::factory()->create(['wid' => $world, 'id' => 12, 'name' => 'Dan', 'tid' => 0, 'rankno' => 3]);
        Village::factory()->count(2)->create(['wid' => $world, 'pid' => 10, 'tid' => 1]);
        Village::factory()->create(['wid' => $world, 'pid' => 11, 'tid' => 2]);
        Village::factory()->create(['wid' => $world, 'pid' => 12, 'tid' => 0]);
        Village::factory()->create(['wid' => $world, 'pid' => 0, 'tid' => 3]);
    }

    /**
     * Cid (20) takes the villages 101 to 106 from the Barbarians, one a day from the 1st
     * @param string $world Name of the world
     */
    private function cidTakesSixVillages(string $world): void
    {
        Player::factory()->create(['wid' => $world, 'id' => 20, 'name' => 'Cid']);
        foreach (range(1, 6) as $day) {
            Village::factory(['wid' => $world, 'id' => 100 + $day, 'pid' => 20])
                ->withConquers(Conquer::factory(['nextpid' => 20, 'timestamp' => "2026-01-0$day 12:00:00"]))
                ->create();
        }
    }
}
