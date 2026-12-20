<?php

namespace Tests\Feature\Repositories;

use App\Models\Player;
use App\Models\Tribe;
use App\Models\Village;
use App\Models\World;
use App\Repositories\VillageRepository;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;

class VillageRepositoryTest extends RepositoryTestCase
{
    private VillageRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new VillageRepository();
        $this->fixture(self::WORLD, '');
    }

    /**
     * Player 10 of tribe 1 owns villages 100 to 102, taking 100 from the Barbarians;
     * 103 is barbarian, 104 belongs to an inactive tribe and 105 to the 11th tribe
     * @param string $world Name of the world
     * @param string $suffix Added to every name
     */
    private function fixture(string $world, string $suffix): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 1, 'rankno' => 1]);
        Tribe::factory()->create(['wid' => $world, 'id' => 2, 'rankno' => 2, 'active' => false]);
        Tribe::factory()->create(['wid' => $world, 'id' => 11, 'rankno' => 11]);
        Player::factory()->create(['wid' => $world, 'id' => 10, 'name' => "Ann$suffix", 'tid' => 1]);
        Player::factory()->create(['wid' => $world, 'id' => 12, 'tid' => 2]);
        Player::factory()->create(['wid' => $world, 'id' => 13, 'tid' => 11]);

        Village::factory()->create(['wid' => $world, 'id' => 100, 'name' => "Alpha Fort$suffix", 'x' => 500, 'y' => 501, 'points' => 100]);
        Village::where('wid', $world)->where('id', 100)->update(['pid' => 10, 'tid' => 1, 'points' => 200, 'timestamp' => '2026-01-10 14:00:00']);
        Village::factory()->create(['wid' => $world, 'id' => 101, 'name' => "Beta_Town$suffix", 'pid' => 10, 'tid' => 1]);
        Village::factory()->create(['wid' => $world, 'id' => 102, 'name' => "Betaxtown$suffix", 'pid' => 10, 'tid' => 1]);
        Village::factory()->create(['wid' => $world, 'id' => 103, 'name' => "Ruins$suffix"]);
        Village::factory()->create(['wid' => $world, 'id' => 104, 'pid' => 12, 'tid' => 2]);
        Village::factory()->create(['wid' => $world, 'id' => 105, 'pid' => 13, 'tid' => 11]);
    }

    public function test_overview_joins_the_owner(): void
    {
        $this->assertSame(
            ['id' => 100, 'name' => 'Alpha Fort', 'x' => 500, 'y' => 501, 'pid' => 10, 'owner' => 'Ann', 'points' => 200, 'provname' => null],
            $this->repository->overview(self::WORLD, 100)->toArray()
        );
        $this->assertSame('Barbarians', $this->repository->overview(self::WORLD, 103)->owner);
    }

    public function test_hourly_carries_the_points_forward_to_the_last_dump(): void
    {
        // 11:00 is before the first history row, 14:00 is the last dump
        $this->assertSame([
            ['points' => 100, 'timestamp' => '2026-01-10 12:00:00'],
            ['points' => 100, 'timestamp' => '2026-01-10 13:00:00'],
            ['points' => 200, 'timestamp' => '2026-01-10 14:00:00'],
        ], json_decode(json_encode($this->repository->hourly(self::WORLD, 100, CarbonImmutable::parse('2026-01-10 10:30:00'))), true));
    }

    public function test_history_lists_the_rows_newest_first_with_the_owner_and_coordinates(): void
    {
        $this->assertSame([
            ['name' => 'Alpha Fort', 'x' => 500, 'y' => 501, 'pid' => 10, 'owner' => 'Ann', 'points' => 200, 'timestamp' => '2026-01-10 14:00:00'],
            ['name' => 'Alpha Fort', 'x' => 500, 'y' => 501, 'pid' => 0, 'owner' => 'Barbarians', 'points' => 100, 'timestamp' => '2026-01-10 12:00:00'],
        ], $this->repository->history(self::WORLD, 100, 1, 3)->getCollection()->toArray());
    }

    public function test_history_pages_carry_the_first_row_of_the_next_page(): void
    {
        $timestamps = fn ($page) => $this->repository->history(self::WORLD, 100, $page, 1)->getCollection()->pluck('timestamp')->all();

        $this->assertSame(['2026-01-10 14:00:00', '2026-01-10 12:00:00'], $timestamps(1));
        $this->assertSame(['2026-01-10 12:00:00'], $timestamps(2));
        $this->assertSame([], $timestamps(3));
        $this->assertSame(2, $this->repository->history(self::WORLD, 100, 1, 1)->total());
    }

    public function test_name_returns_the_name_and_coordinates(): void
    {
        $this->assertSame(['name' => 'Alpha Fort', 'x' => 500, 'y' => 501], $this->repository->name(self::WORLD, 100)->toArray());
    }

    public function test_of_player_lists_the_villages_by_id(): void
    {
        $this->assertSame([100, 101, 102], array_column($this->rows($this->repository->ofPlayer(self::WORLD, 10, '', 1, 12), ['id']), 'id'));
        $this->assertSame([103], array_column($this->rows($this->repository->ofPlayer(self::WORLD, 0, '', 1, 12), ['id']), 'id'));
        $this->assertSame(
            [['id' => 100, 'name' => 'Alpha Fort', 'x' => 500, 'y' => 501, 'points' => 200, 'provname' => null]],
            $this->rows($this->repository->ofPlayer(self::WORLD, 10, 'alpha', 1, 12), ['id', 'name', 'x', 'y', 'points', 'provname'])
        );
    }

    public function test_of_tribe_lists_the_villages_by_id(): void
    {
        $this->assertSame([100, 101, 102], array_column($this->rows($this->repository->ofTribe(self::WORLD, 1, '', 1, 12), ['id']), 'id'));
        $this->assertSame([103], array_column($this->rows($this->repository->ofTribe(self::WORLD, 0, '', 1, 12), ['id']), 'id'));
    }

    #[DataProvider('lists')]
    public function test_list_pages(string $method, int $id): void
    {
        $this->assertPages(fn ($page, $items) => $this->repository->$method(self::WORLD, $id, '', $page, $items), 3);
    }

    #[DataProvider('lists')]
    public function test_list_filters_on_the_names_ignoring_case(string $method, int $id): void
    {
        $ids = fn (string $filter) => array_column($this->rows($this->repository->$method(self::WORLD, $id, $filter, 1, 12), ['id']), 'id');

        $this->assertSame([100], $ids('fort'));
        $this->assertSame([100], $ids('Fort'));
        // %, _ and \ match literally
        $this->assertSame([101], $ids('beta_t'));
        $this->assertSame([], $ids('%'));
        $this->assertSame([], $ids('beta\\_t'));
        $page = $this->repository->$method(self::WORLD, $id, 'zzz', 1, 12);
        $this->assertSame(0, $page->total());
        $this->assertSame([], $page->items());
    }

    public static function lists(): array
    {
        return [
            'ofPlayer' => ['ofPlayer', 10],
            'ofTribe' => ['ofTribe', 1],
        ];
    }

    public function test_count_owned_by_top10_tribes_leaves_out_inactive_and_lower_tribes(): void
    {
        $this->assertSame(3, $this->repository->countOwnedByTop10Tribes(self::WORLD));
    }

    #[DataProvider('methods')]
    public function test_ignores_other_worlds(string $method, array $args): void
    {
        $expected = json_encode($this->repository->$method(self::WORLD, ...$args));
        World::factory()->create(['wid' => 'zz2']);
        $this->fixture('zz2', ' 2');
        Village::where('wid', 'zz2')->update(['points' => 300, 'x' => 1, 'y' => 2, 'timestamp' => '2026-01-10 16:00:00']);
        Tribe::where('wid', 'zz2')->update(['active' => true, 'rankno' => 3]);

        $this->assertSame($expected, json_encode($this->repository->$method(self::WORLD, ...$args)));
    }

    public static function methods(): array
    {
        return [
            'overview' => ['overview', [100]],
            'hourly' => ['hourly', [100, CarbonImmutable::parse('2026-01-10 10:30:00')]],
            'history' => ['history', [100, 1, 3]],
            'name' => ['name', [100]],
            'ofPlayer' => ['ofPlayer', [10, '', 1, 12]],
            'ofTribe' => ['ofTribe', [1, '', 1, 12]],
            'countOwnedByTop10Tribes' => ['countOwnedByTop10Tribes', []],
        ];
    }
}
