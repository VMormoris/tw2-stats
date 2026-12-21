<?php

namespace Tests\Feature\Repositories;

use App\Models\Player;
use App\Models\Tribe;
use App\Models\Village;
use App\Models\World;
use App\Repositories\VillageRepository;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Every world starts with tribe 0 (Not in tribe) and player 0 (Barbarians).
 * Updating a village stands for a later dump: the trigger copies the new row to the history.
 */
class VillageRepositoryTest extends RepositoryTestCase
{
    private VillageRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new VillageRepository();
    }

    public function test_overview_joins_the_owner(): void
    {
        Player::factory()->create(['wid' => self::WORLD, 'id' => 10, 'name' => 'Ann']);
        Village::factory()->create(['wid' => self::WORLD, 'id' => 100, 'name' => 'Alpha Fort', 'x' => 500, 'y' => 501, 'pid' => 10, 'points' => 200]);

        $this->assertSame(
            ['id' => 100, 'name' => 'Alpha Fort', 'x' => 500, 'y' => 501, 'pid' => 10, 'owner' => 'Ann', 'points' => 200, 'provname' => null],
            $this->repository->overview(self::WORLD, 100)->toArray()
        );
    }

    public function test_overview_names_the_barbarians_as_owner(): void
    {
        Village::factory()->create(['wid' => self::WORLD, 'id' => 100, 'pid' => 0]);

        $this->assertSame('Barbarians', $this->repository->overview(self::WORLD, 100)->owner);
    }

    public function test_hourly_gives_the_graph_one_point_per_hour(): void
    {
        Village::factory()->create(['wid' => self::WORLD, 'id' => 100, 'points' => 100, 'timestamp' => '2026-01-10 12:00:00']);
        Village::where('wid', self::WORLD)->where('id', 100)->update(['points' => 200, 'timestamp' => '2026-01-10 14:00:00']);

        $points = $this->repository->hourly(self::WORLD, 100, CarbonImmutable::parse('2026-01-10 10:30:00'));

        // No point at 11:00, before the village's first row. No row at 13:00,
        // so the graph repeats the points of 12:00. 14:00 is the last dump.
        $this->assertSame([
            ['points' => 100, 'timestamp' => '2026-01-10 12:00:00'],
            ['points' => 100, 'timestamp' => '2026-01-10 13:00:00'],
            ['points' => 200, 'timestamp' => '2026-01-10 14:00:00'],
        ], $this->arrays($points));
    }

    public function test_history_lists_the_rows_newest_first_with_the_owner_and_coordinates(): void
    {
        Player::factory()->create(['wid' => self::WORLD, 'id' => 10, 'name' => 'Ann']);
        Village::factory()->create(['wid' => self::WORLD, 'id' => 100, 'name' => 'Alpha Fort', 'x' => 500, 'y' => 501, 'pid' => 0, 'points' => 100, 'timestamp' => '2026-01-10 12:00:00']);
        Village::where('wid', self::WORLD)->where('id', 100)->update(['pid' => 10, 'points' => 200, 'timestamp' => '2026-01-10 14:00:00']);

        $this->assertSame([
            ['name' => 'Alpha Fort', 'x' => 500, 'y' => 501, 'pid' => 10, 'owner' => 'Ann', 'points' => 200, 'timestamp' => '2026-01-10 14:00:00'],
            ['name' => 'Alpha Fort', 'x' => 500, 'y' => 501, 'pid' => 0, 'owner' => 'Barbarians', 'points' => 100, 'timestamp' => '2026-01-10 12:00:00'],
        ], $this->repository->history(self::WORLD, 100, 1, 3)->getCollection()->toArray());
    }

    public function test_history_pages_carry_the_first_row_of_the_next_page(): void
    {
        Village::factory()->create(['wid' => self::WORLD, 'id' => 100, 'points' => 100, 'timestamp' => '2026-01-10 12:00:00']);
        Village::where('wid', self::WORLD)->where('id', 100)->update(['points' => 200, 'timestamp' => '2026-01-10 14:00:00']);

        $timestamps = fn (int $page) => $this->repository->history(self::WORLD, 100, $page, 1)->getCollection()->pluck('timestamp')->all();

        // Pages of 1 row: page 1 also carries the row of page 2, so the page can show what changed
        $this->assertSame(['2026-01-10 14:00:00', '2026-01-10 12:00:00'], $timestamps(1));
        $this->assertSame(['2026-01-10 12:00:00'], $timestamps(2));
        $this->assertSame([], $timestamps(3));
        // The carried row is not counted
        $this->assertSame(2, $this->repository->history(self::WORLD, 100, 1, 1)->total());
    }

    public function test_name_returns_the_name_and_coordinates(): void
    {
        Village::factory()->create(['wid' => self::WORLD, 'id' => 100, 'name' => 'Alpha Fort', 'x' => 500, 'y' => 501]);

        $this->assertSame(['name' => 'Alpha Fort', 'x' => 500, 'y' => 501], $this->repository->name(self::WORLD, 100)->toArray());
    }

    public function test_of_player_lists_the_villages_by_id(): void
    {
        $this->annAndBobVillages();

        $this->assertSame([100, 101, 102], $this->ids($this->repository->ofPlayer(self::WORLD, 10, '', 1, 12)));
        $this->assertSame(
            [['id' => 100, 'name' => 'Alpha Fort', 'x' => 500, 'y' => 501, 'points' => 200, 'provname' => null]],
            $this->rows($this->repository->ofPlayer(self::WORLD, 10, 'alpha', 1, 12), ['id', 'name', 'x', 'y', 'points', 'provname'])
        );
        // Player 0 lists the barbarian villages
        $this->assertSame([104], $this->ids($this->repository->ofPlayer(self::WORLD, 0, '', 1, 12)));
    }

    public function test_of_tribe_lists_the_villages_by_id(): void
    {
        $this->annAndBobVillages();

        $this->assertSame([100, 101, 102], $this->ids($this->repository->ofTribe(self::WORLD, 1, '', 1, 12)));
        // Tribe 0 lists the villages outside any tribe, here the barbarian village
        $this->assertSame([104], $this->ids($this->repository->ofTribe(self::WORLD, 0, '', 1, 12)));
    }

    /**
     * @param Closure(VillageRepository, string $filter, int $page, int $items): mixed $list The list of Ann's villages
     */
    #[DataProvider('annsVillages')]
    public function test_list_pages(Closure $list): void
    {
        $this->annAndBobVillages();

        $this->assertPages(fn (int $page, int $items) => $list($this->repository, '', $page, $items), 3);
    }

    /**
     * @param Closure(VillageRepository, string $filter, int $page, int $items): mixed $list The list of Ann's villages
     */
    #[DataProvider('annsVillages')]
    public function test_list_filters_on_the_lowercase_name(Closure $list): void
    {
        $this->annAndBobVillages();
        $ids = fn (string $filter) => $this->ids($list($this->repository, $filter, 1, 12));

        // Bob's Gamma Fort is not Ann's
        $this->assertSame([100], $ids('fort'));
        // The service lowercases the filter, the repository takes it as it is
        $this->assertSame([], $ids('Fort'));
        // %, _ and \ match literally
        $this->assertSame([101], $ids('beta_t'));
        $this->assertSame([], $ids('%'));
        $this->assertSame([], $ids('beta\\_t'));
        $page = $list($this->repository, 'zzz', 1, 12);
        $this->assertSame(0, $page->total());
        $this->assertSame([], $page->items());
    }

    public static function annsVillages(): array
    {
        return [
            'ofPlayer' => [fn (VillageRepository $repository, string $filter, int $page, int $items) => $repository->ofPlayer(self::WORLD, 10, $filter, $page, $items)],
            'ofTribe' => [fn (VillageRepository $repository, string $filter, int $page, int $items) => $repository->ofTribe(self::WORLD, 1, $filter, $page, $items)],
        ];
    }

    public function test_count_owned_by_top10_tribes_leaves_out_lower_tribes(): void
    {
        Tribe::factory()->create(['wid' => self::WORLD, 'id' => 1, 'rankno' => 10]);
        Tribe::factory()->create(['wid' => self::WORLD, 'id' => 2, 'rankno' => 11]);
        Player::factory()->create(['wid' => self::WORLD, 'id' => 10, 'tid' => 1]);
        Player::factory()->create(['wid' => self::WORLD, 'id' => 11, 'tid' => 2]);
        Village::factory()->create(['wid' => self::WORLD, 'id' => 100, 'pid' => 10, 'tid' => 1]);
        Village::factory()->create(['wid' => self::WORLD, 'id' => 101, 'pid' => 10, 'tid' => 1]);
        Village::factory()->create(['wid' => self::WORLD, 'id' => 102, 'pid' => 11, 'tid' => 2]);
        Village::factory()->create(['wid' => self::WORLD, 'id' => 103, 'pid' => 0, 'tid' => 0]);

        $this->assertSame(2, $this->repository->countOwnedByTop10Tribes(self::WORLD));
    }

    /**
     * @param Closure(VillageRepository): mixed $lookup A lookup of an id world zz1 does not have
     */
    #[DataProvider('lookups')]
    public function test_lookups_fail_for_an_unknown_id(Closure $lookup): void
    {
        $this->expectException(ModelNotFoundException::class);
        $lookup($this->repository);
    }

    public static function lookups(): array
    {
        return [
            'overview' => [fn (VillageRepository $repository) => $repository->overview(self::WORLD, 99)],
            'name' => [fn (VillageRepository $repository) => $repository->name(self::WORLD, 99)],
        ];
    }

    /**
     * @param Closure(VillageRepository): mixed $query A query on world zz1
     */
    #[DataProvider('queries')]
    public function test_ignores_other_worlds(Closure $query): void
    {
        $this->annTakesAlphaFort(self::WORLD, 100);
        $expected = $query($this->repository);

        // The same ids in zz0, with other values and names. Its partitions come before
        // zz1's, so a query without the world filter finds its rows first
        World::factory()->create(['wid' => 'zz0']);
        $this->annTakesAlphaFort('zz0', 300);
        Player::where('wid', 'zz0')->where('id', 10)->update(['name' => 'Ann 2', 'nname' => 'ann 2']);

        $this->assertEquals($expected, $query($this->repository));
    }

    public static function queries(): array
    {
        return [
            'overview' => [fn (VillageRepository $repository) => $repository->overview(self::WORLD, 100)],
            'hourly' => [fn (VillageRepository $repository) => $repository->hourly(self::WORLD, 100, CarbonImmutable::parse('2026-01-10 10:30:00'))],
            'history' => [fn (VillageRepository $repository) => $repository->history(self::WORLD, 100, 1, 3)],
            'name' => [fn (VillageRepository $repository) => $repository->name(self::WORLD, 100)],
            'ofPlayer' => [fn (VillageRepository $repository) => $repository->ofPlayer(self::WORLD, 10, '', 1, 12)],
            'ofTribe' => [fn (VillageRepository $repository) => $repository->ofTribe(self::WORLD, 1, '', 1, 12)],
            'countOwnedByTop10Tribes' => [fn (VillageRepository $repository) => $repository->countOwnedByTop10Tribes(self::WORLD)],
        ];
    }

    /**
     * Ann (player 10) of tribe 1 owns Alpha Fort (100), Beta_Town (101) and Betaxtown (102).
     * Bob (player 11) of tribe 2 owns Gamma Fort (103). Ruins (104) is barbarian.
     */
    private function annAndBobVillages(): void
    {
        Tribe::factory()->create(['wid' => self::WORLD, 'id' => 1]);
        Tribe::factory()->create(['wid' => self::WORLD, 'id' => 2]);
        Player::factory()->create(['wid' => self::WORLD, 'id' => 10, 'name' => 'Ann', 'tid' => 1]);
        Player::factory()->create(['wid' => self::WORLD, 'id' => 11, 'name' => 'Bob', 'tid' => 2]);
        Village::factory()->create(['wid' => self::WORLD, 'id' => 100, 'name' => 'Alpha Fort', 'x' => 500, 'y' => 501, 'pid' => 10, 'tid' => 1, 'points' => 200]);
        Village::factory()->create(['wid' => self::WORLD, 'id' => 101, 'name' => 'Beta_Town', 'pid' => 10, 'tid' => 1]);
        Village::factory()->create(['wid' => self::WORLD, 'id' => 102, 'name' => 'Betaxtown', 'pid' => 10, 'tid' => 1]);
        Village::factory()->create(['wid' => self::WORLD, 'id' => 103, 'name' => 'Gamma Fort', 'pid' => 11, 'tid' => 2]);
        Village::factory()->create(['wid' => self::WORLD, 'id' => 104, 'name' => 'Ruins', 'pid' => 0, 'tid' => 0]);
    }

    /**
     * Ann (player 10) of tribe 1, ranked 1, takes Alpha Fort (100) from the Barbarians at 14:00
     * @param string $world Name of the world
     * @param int $points Points of the village before Ann takes it, doubled after
     */
    private function annTakesAlphaFort(string $world, int $points): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 1, 'rankno' => 1]);
        Player::factory()->create(['wid' => $world, 'id' => 10, 'name' => 'Ann', 'tid' => 1]);
        Village::factory()->create(['wid' => $world, 'id' => 100, 'name' => 'Alpha Fort', 'pid' => 0, 'tid' => 0, 'points' => $points, 'timestamp' => '2026-01-10 12:00:00']);
        Village::where('wid', $world)->where('id', 100)->update(['pid' => 10, 'tid' => 1, 'points' => 2 * $points, 'timestamp' => '2026-01-10 14:00:00']);
    }
}
