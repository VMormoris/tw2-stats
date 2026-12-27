<?php

namespace Tests\Feature\Repositories;

use App\Models\Player;
use App\Models\World;
use App\Repositories\WorldRepository;
use Illuminate\Support\Facades\Cache;

class WorldRepositoryTest extends RepositoryTestCase
{
    private WorldRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new WorldRepository();
    }

    public function test_directory_lists_public_fields_across_servers_by_player_count(): void
    {
        World::factory()->create([
            'wid' => 'gr2', 'name' => 'Alpha', 'server' => 'gr', 'finished' => true,
            'tribes' => 3, 'players' => 20, 'villages' => 400,
        ]);

        $worlds = collect($this->repository->directory())->whereIn('wid', ['gr2', self::WORLD])->values();

        $this->assertSame(['gr2', self::WORLD], $worlds->pluck('wid')->all());
        $this->assertSame([
            'wid' => 'gr2', 'name' => 'Alpha', 'server' => 'gr', 'finished' => true,
            'players' => 20, 'tribes' => 3, 'villages' => 400,
        ], $worlds->first());
    }

    public function test_overview_returns_the_listed_columns(): void
    {
        // Updated after zz0 is added, zz1's row is stored after zz0's,
        // so a query without the world filter finds zz0 first
        World::factory()->create([
            'wid' => 'zz0', 'name' => 'Beta', 'win_condition' => 'Domination', 'win_ammount' => 80,
            'tribes' => 5, 'players' => 50, 'villages' => 900,
            'start' => '2026-02-01',
        ]);
        World::where('wid', self::WORLD)->update([
            'name' => 'Alpha', 'win_condition' => 'VP', 'win_ammount' => 1000,
            'tribes' => 3, 'players' => 20, 'villages' => 400,
            'start' => '2026-01-01', 'end' => '2026-06-01',
        ]);

        $this->assertSame([
            'name' => 'Alpha',
            'win_condition' => 'VP',
            'win_ammount' => 1000,
            'tribes' => 3,
            'players' => 20,
            'villages' => 400,
            'start' => '2026-01-01',
            'end' => '2026-06-01',
        ], $this->repository->overview(self::WORLD)->toArray());
    }

    public function test_exists_finds_only_the_worlds_in_the_table(): void
    {
        Cache::forget('worlds.ids');

        $this->assertTrue($this->repository->exists(self::WORLD));
        $this->assertFalse($this->repository->exists('zz9'));
        $this->assertFalse($this->repository->exists(strtoupper(self::WORLD)));
    }

    public function test_last_update_is_the_worlds_latest_dump(): void
    {
        World::factory()->create(['wid' => 'zz0']);
        Player::factory()->create(['wid' => self::WORLD, 'timestamp' => '2026-01-10 12:00:00']);
        Player::factory()->create(['wid' => self::WORLD, 'timestamp' => '2026-01-09 12:00:00']);
        Player::factory()->create(['wid' => 'zz0', 'timestamp' => '2026-01-11 12:00:00']);

        $this->assertSame('2026-01-10 12:00:00', $this->repository->lastUpdate(self::WORLD)->format('Y-m-d H:i:s'));
    }

    public function test_today_is_the_end_of_a_finished_world(): void
    {
        $this->travelTo('2026-03-01 09:00:00');
        Player::factory()->create(['wid' => self::WORLD, 'timestamp' => '2026-01-10 12:00:00']);
        $today = fn () => $this->repository->today(self::WORLD)->format('Y-m-d H:i:s');

        $this->assertSame('2026-03-01 09:00:00', $today());

        // No end date is set
        World::where('wid', self::WORLD)->update(['finished' => true]);
        $this->assertSame('2026-01-10 12:00:00', $today());

        World::where('wid', self::WORLD)->update(['end' => '2026-01-11']);
        $this->assertSame('2026-01-11 00:00:00', $today());
    }

    public function test_name_returns_the_name(): void
    {
        World::where('wid', self::WORLD)->update(['name' => 'Alpha']);
        World::factory()->create(['wid' => 'zz0', 'name' => 'Beta']);

        $this->assertSame('Alpha', $this->repository->name(self::WORLD));
        $this->assertSame('Beta', $this->repository->name('zz0'));
    }
}
