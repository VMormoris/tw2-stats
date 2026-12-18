<?php

namespace Tests\Feature\Repositories;

use App\Models\Player;
use App\Models\Tribe;
use App\Models\TribeChange;
use App\Models\World;
use App\Repositories\TribeChangeRepository;
use PHPUnit\Framework\Attributes\DataProvider;

class TribeChangeRepositoryTest extends RepositoryTestCase
{
    private TribeChangeRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new TribeChangeRepository();
        $this->fixture(self::WORLD, '');
    }

    /**
     * Player 10 joins tribe 1 when inserted, moves to tribe 2, then rejoins tribe 2
     * @param string $world Name of the world
     * @param string $suffix Added to every name
     */
    private function fixture(string $world, string $suffix): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 1, 'name' => "Alpha$suffix"]);
        Tribe::factory()->create(['wid' => $world, 'id' => 2, 'name' => "Beta$suffix"]);
        // The trigger records 0 -> 1, then 1 -> 2
        Player::factory()->create(['wid' => $world, 'id' => 10, 'name' => "Ann$suffix", 'tid' => 1]);
        Player::where('wid', $world)->where('id', 10)->update(['tid' => 2, 'timestamp' => '2026-01-11 12:00:00']);
        TribeChange::factory()->create(['wid' => $world, 'pid' => 10, 'prevtid' => 2, 'nexttid' => 2, 'timestamp' => '2026-01-12 12:00:00']);
        Player::factory()->create(['wid' => $world, 'id' => 11, 'name' => "Bob$suffix"]);
    }

    public function test_of_player_lists_the_changes_newest_first_with_the_tribe_names(): void
    {
        $this->assertSame([
            ['prevtid' => 2, 'old tribe' => 'Beta', 'nexttid' => 2, 'new tribe' => 'Beta', 'timestamp' => '2026-01-12 12:00:00'],
            ['prevtid' => 1, 'old tribe' => 'Alpha', 'nexttid' => 2, 'new tribe' => 'Beta', 'timestamp' => '2026-01-11 12:00:00'],
            ['prevtid' => 0, 'old tribe' => 'Not in tribe', 'nexttid' => 1, 'new tribe' => 'Alpha', 'timestamp' => '2026-01-10 12:00:00'],
        ], $this->rows($this->repository->ofPlayer(self::WORLD, 10, 1, 12), ['prevtid', 'old tribe', 'nexttid', 'new tribe', 'timestamp']));
    }

    public function test_of_player_pages(): void
    {
        $this->assertPages(fn ($page, $items) => $this->repository->ofPlayer(self::WORLD, 10, $page, $items), 3);
    }

    public function test_of_player_without_changes_is_empty(): void
    {
        $page = $this->repository->ofPlayer(self::WORLD, 11, 1, 12);
        $this->assertSame(0, $page->total());
        $this->assertSame([], $page->items());
    }

    public function test_of_tribe_lists_the_changes_that_left_or_joined_it(): void
    {
        $columns = ['pid', 'player', 'nexttid', 'new tribe', 'timestamp'];
        $this->assertSame([
            ['pid' => 10, 'player' => 'Ann', 'nexttid' => 2, 'new tribe' => 'Beta', 'timestamp' => '2026-01-11 12:00:00'],
            ['pid' => 10, 'player' => 'Ann', 'nexttid' => 1, 'new tribe' => 'Alpha', 'timestamp' => '2026-01-10 12:00:00'],
        ], $this->rows($this->repository->ofTribe(self::WORLD, 1, 1, 12), $columns));
        $this->assertSame([
            ['pid' => 10, 'player' => 'Ann', 'nexttid' => 2, 'new tribe' => 'Beta', 'timestamp' => '2026-01-12 12:00:00'],
            ['pid' => 10, 'player' => 'Ann', 'nexttid' => 2, 'new tribe' => 'Beta', 'timestamp' => '2026-01-11 12:00:00'],
        ], $this->rows($this->repository->ofTribe(self::WORLD, 2, 1, 12), $columns));
    }

    public function test_of_tribe_pages(): void
    {
        TribeChange::factory()->create(['pid' => 11, 'prevtid' => 1, 'nexttid' => 0, 'timestamp' => '2026-01-13 12:00:00']);

        $this->assertPages(fn ($page, $items) => $this->repository->ofTribe(self::WORLD, 1, $page, $items), 3);
    }

    public function test_of_tribe_without_changes_is_empty(): void
    {
        Tribe::factory()->create(['id' => 3]);

        $page = $this->repository->ofTribe(self::WORLD, 3, 1, 12);
        $this->assertSame(0, $page->total());
        $this->assertSame([], $page->items());
    }

    public function test_counts_leave_out_changes_back_into_the_same_tribe(): void
    {
        $this->assertSame(2, $this->repository->countMovesOfPlayer(self::WORLD, 10));
        $this->assertSame(0, $this->repository->countMovesOfPlayer(self::WORLD, 11));
        $this->assertSame(2, $this->repository->countMovesOfTribe(self::WORLD, 1));
        $this->assertSame(1, $this->repository->countMovesOfTribe(self::WORLD, 2));
    }

    #[DataProvider('methods')]
    public function test_ignores_other_worlds(string $method, array $args): void
    {
        $expected = json_encode($this->repository->$method(self::WORLD, ...$args));
        World::factory()->create(['wid' => 'zz2']);
        $this->fixture('zz2', ' 2');
        TribeChange::factory()->create(['wid' => 'zz2', 'pid' => 10, 'prevtid' => 1, 'nexttid' => 2, 'timestamp' => '2026-01-13 12:00:00']);

        $this->assertSame($expected, json_encode($this->repository->$method(self::WORLD, ...$args)));
    }

    public static function methods(): array
    {
        return [
            'ofPlayer' => ['ofPlayer', [10, 1, 12]],
            'ofTribe' => ['ofTribe', [2, 1, 12]],
            'countMovesOfPlayer' => ['countMovesOfPlayer', [10]],
            'countMovesOfTribe' => ['countMovesOfTribe', [2]],
        ];
    }
}
