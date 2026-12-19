<?php

namespace Tests\Feature\Repositories;

use App\Models\World;
use App\Repositories\WorldRepository;

class WorldRepositoryTest extends RepositoryTestCase
{
    private WorldRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new WorldRepository();
        World::where('wid', self::WORLD)->update([
            'name' => 'Alpha', 'win_condition' => 'VP', 'win_ammount' => 1000,
            'tribes' => 3, 'players' => 20, 'villages' => 400,
            'start' => '2026-01-01', 'end' => '2026-06-01',
        ]);
        World::factory()->create([
            'wid' => 'zz2', 'name' => 'Beta', 'win_condition' => 'Domination', 'win_ammount' => 80,
            'tribes' => 5, 'players' => 50, 'villages' => 900,
            'start' => '2026-02-01',
        ]);
    }

    public function test_overview_returns_the_listed_columns(): void
    {
        $this->assertSame([
            'win_condition' => 'VP',
            'win_ammount' => 1000,
            'tribes' => 3,
            'players' => 20,
            'villages' => 400,
            'start' => '2026-01-01',
            'end' => '2026-06-01',
        ], $this->repository->overview(self::WORLD)->toArray());
    }

    public function test_name_returns_the_name(): void
    {
        $this->assertSame('Alpha', $this->repository->name(self::WORLD));
        $this->assertSame('Beta', $this->repository->name('zz2'));
    }
}
