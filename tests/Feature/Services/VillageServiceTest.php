<?php

namespace Tests\Feature\Services;

use App\Models\Player;
use App\Models\Tribe;
use App\Models\Village;
use App\Models\World;
use App\Services\VillageService;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class VillageServiceTest extends ServiceTestCase
{
    private VillageService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = $this->app->make(VillageService::class);
    }

    public function test_global_conquers_returns_the_page(): void
    {
        $this->bobThenAnnTakeFort(self::WORLD);

        $this->assertPage($this->service->global_conquers(self::WORLD, '', 1, 10), 2, 'timestamp', ['2026-01-10 14:00:00', '2026-01-09 12:00:00']);
        $this->assertPage($this->service->global_conquers(self::WORLD, 'ann', 1, 10), 1, 'timestamp', ['2026-01-10 14:00:00']);
    }

    public function test_overview_adds_the_takeovers_and_the_points_of_the_past_3_days(): void
    {
        // The graphs end at the last dump the village was in, however long ago it was
        $this->travelTo('2026-03-01 09:00:00');
        $this->bobThenAnnTakeFort(self::WORLD);

        $overview = $this->service->overview(self::WORLD, 100);

        $this->assertSame(['details', 'graphs_data'], array_keys($overview));
        $this->assertSame(['id' => 100, 'name' => 'Fort', 'x' => 500, 'y' => 600, 'pid' => 10, 'owner' => 'Ann', 'points' => 200, 'provname' => null, 'conquers' => 2], $overview['details']->toArray());
        // Hourly since the village's first dump, on the 8th at 12:00, to the last one, on
        // the 10th at 14:00
        $points = collect($this->arrays($overview['graphs_data']));
        $this->assertCount(51, $points);
        $this->assertSame(['points' => 100, 'timestamp' => '2026-01-08 12:00:00'], $points->first());
        $this->assertSame(['points' => 200, 'timestamp' => '2026-01-10 14:00:00'], $points->last());
    }

    /**
     * @param Closure(VillageService): mixed $lookup A lookup of an id world zz1 does not have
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
            'overview' => [fn (VillageService $service) => $service->overview(self::WORLD, 99)],
            'name' => [fn (VillageService $service) => $service->name(self::WORLD, 99)],
        ];
    }

    public function test_history_returns_the_page(): void
    {
        $this->bobThenAnnTakeFort(self::WORLD);

        // The page of 2 also carries the first row of the next
        $this->assertPage($this->service->history(self::WORLD, 100, 1, 2), 3, 'timestamp', ['2026-01-10 14:00:00', '2026-01-09 12:00:00', '2026-01-08 12:00:00']);
    }

    public function test_conquers_returns_the_page(): void
    {
        $this->bobThenAnnTakeFort(self::WORLD);

        $this->assertPage($this->service->conquers(self::WORLD, 100, '', 1, 10), 2, 'timestamp', ['2026-01-10 14:00:00', '2026-01-09 12:00:00']);
        $this->assertPage($this->service->conquers(self::WORLD, 100, 'ann', 1, 10), 1, 'timestamp', ['2026-01-10 14:00:00']);
    }

    public function test_name_adds_the_coordinates(): void
    {
        $this->bobThenAnnTakeFort(self::WORLD);

        $this->assertSame('Fort (500|600)', $this->service->name(self::WORLD, 100));
    }

    /**
     * @param Closure(VillageService): mixed $call A call on world zz1
     */
    #[DataProvider('calls')]
    public function test_ignores_other_worlds(Closure $call): void
    {
        $this->bobThenAnnTakeFort(self::WORLD);
        $expected = $call($this->service);

        // The same ids in zz0, with other values. Its partitions come before zz1's,
        // so a query without the world filter finds its rows first.
        World::factory()->create(['wid' => 'zz0']);
        $this->bobThenAnnTakeFort('zz0');
        Village::where('wid', 'zz0')->update(['name' => 'Keep', 'nname' => 'keep', 'x' => 400, 'points' => 900, 'timestamp' => '2026-01-10 16:00:00']);

        $this->assertEquals($expected, $call($this->service));
    }

    public static function calls(): array
    {
        return [
            'global_conquers' => [fn (VillageService $service) => $service->global_conquers(self::WORLD, '', 1, 10)],
            'overview' => [fn (VillageService $service) => $service->overview(self::WORLD, 100)],
            'history' => [fn (VillageService $service) => $service->history(self::WORLD, 100, 1, 10)],
            'conquers' => [fn (VillageService $service) => $service->conquers(self::WORLD, 100, '', 1, 10)],
            'name' => [fn (VillageService $service) => $service->name(self::WORLD, 100)],
        ];
    }

    /**
     * Fort (100) at 500|600 is a Barbarian village of 100 points on the 8th at 12:00.
     * Bob (11) takes it on the 9th at 12:00, at 150 points, and Ann (10) of Alpha (1)
     * takes it from him on the 10th at 14:00, at 200 points
     * @param string $world Name of the world
     */
    private function bobThenAnnTakeFort(string $world): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 1, 'name' => 'Alpha']);
        Player::factory()->create(['wid' => $world, 'id' => 10, 'name' => 'Ann', 'tid' => 1]);
        Player::factory()->create(['wid' => $world, 'id' => 11, 'name' => 'Bob']);
        Village::factory()->create(['wid' => $world, 'id' => 100, 'name' => 'Fort', 'x' => 500, 'y' => 600, 'pid' => 0, 'points' => 100, 'timestamp' => '2026-01-08 12:00:00']);
        Village::where('wid', $world)->where('id', 100)->update(['pid' => 11, 'points' => 150, 'timestamp' => '2026-01-09 12:00:00']);
        Village::where('wid', $world)->where('id', 100)->update(['pid' => 10, 'tid' => 1, 'points' => 200, 'timestamp' => '2026-01-10 14:00:00']);
    }
}
