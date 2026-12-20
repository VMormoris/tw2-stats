<?php

namespace Tests\Feature\Repositories;

use App\Models\Player;
use App\Models\Tribe;
use App\Models\World;
use App\Repositories\TribeChangeRepository;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Every world starts with tribe 0 (Not in tribe) and player 0 (Barbarians).
 * The trigger records a tribe change when a player is inserted in a tribe or
 * an update changes the player's tribe.
 */
class TribeChangeRepositoryTest extends RepositoryTestCase
{
    private TribeChangeRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new TribeChangeRepository();
    }

    public function test_of_player_lists_the_changes_newest_first_with_the_tribe_names(): void
    {
        $this->annMovesFromAlphaToBetaThenLeaves(self::WORLD);

        $this->assertSame([
            ['prevtid' => 2, 'old tribe' => 'Beta', 'nexttid' => 0, 'new tribe' => 'Not in tribe', 'timestamp' => '2026-01-12 12:00:00'],
            ['prevtid' => 1, 'old tribe' => 'Alpha', 'nexttid' => 2, 'new tribe' => 'Beta', 'timestamp' => '2026-01-11 12:00:00'],
            ['prevtid' => 0, 'old tribe' => 'Not in tribe', 'nexttid' => 1, 'new tribe' => 'Alpha', 'timestamp' => '2026-01-10 12:00:00'],
        ], $this->rows($this->repository->ofPlayer(self::WORLD, 10, 1, 12), ['prevtid', 'old tribe', 'nexttid', 'new tribe', 'timestamp']));
    }

    public function test_of_player_pages(): void
    {
        $this->annMovesFromAlphaToBetaThenLeaves(self::WORLD);

        $this->assertPages(fn (int $page, int $items) => $this->repository->ofPlayer(self::WORLD, 10, $page, $items), 3);
    }

    public function test_of_player_without_changes_is_empty(): void
    {
        Player::factory()->create(['wid' => self::WORLD, 'id' => 11, 'tid' => 0]);

        $page = $this->repository->ofPlayer(self::WORLD, 11, 1, 12);
        $this->assertSame(0, $page->total());
        $this->assertSame([], $page->items());
    }

    public function test_of_tribe_lists_the_changes_that_left_or_joined_it(): void
    {
        $this->annMovesFromAlphaToBetaThenLeaves(self::WORLD);
        $columns = ['pid', 'player', 'nexttid', 'new tribe', 'timestamp'];

        $this->assertSame([
            ['pid' => 10, 'player' => 'Ann', 'nexttid' => 2, 'new tribe' => 'Beta', 'timestamp' => '2026-01-11 12:00:00'],
            ['pid' => 10, 'player' => 'Ann', 'nexttid' => 1, 'new tribe' => 'Alpha', 'timestamp' => '2026-01-10 12:00:00'],
        ], $this->rows($this->repository->ofTribe(self::WORLD, 1, 1, 12), $columns));
        $this->assertSame([
            ['pid' => 10, 'player' => 'Ann', 'nexttid' => 0, 'new tribe' => 'Not in tribe', 'timestamp' => '2026-01-12 12:00:00'],
            ['pid' => 10, 'player' => 'Ann', 'nexttid' => 2, 'new tribe' => 'Beta', 'timestamp' => '2026-01-11 12:00:00'],
        ], $this->rows($this->repository->ofTribe(self::WORLD, 2, 1, 12), $columns));
    }

    public function test_of_tribe_pages(): void
    {
        $this->annMovesFromAlphaToBetaThenLeaves(self::WORLD);
        // Bob joins Alpha, then leaves it: Alpha has 4 changes
        Player::factory()->create(['wid' => self::WORLD, 'id' => 11, 'tid' => 1, 'timestamp' => '2026-01-10 12:00:00']);
        Player::where('wid', self::WORLD)->where('id', 11)->update(['tid' => 0, 'timestamp' => '2026-01-13 12:00:00']);

        $this->assertPages(fn (int $page, int $items) => $this->repository->ofTribe(self::WORLD, 1, $page, $items), 4);
    }

    public function test_of_tribe_without_changes_is_empty(): void
    {
        Tribe::factory()->create(['wid' => self::WORLD, 'id' => 3]);

        $page = $this->repository->ofTribe(self::WORLD, 3, 1, 12);
        $this->assertSame(0, $page->total());
        $this->assertSame([], $page->items());
    }

    public function test_counts_the_moves_of_a_player_or_tribe(): void
    {
        $this->annMovesFromAlphaToBetaThenLeaves(self::WORLD);
        Player::factory()->create(['wid' => self::WORLD, 'id' => 11, 'tid' => 0]);

        $this->assertSame(3, $this->repository->countMovesOfPlayer(self::WORLD, 10));
        $this->assertSame(0, $this->repository->countMovesOfPlayer(self::WORLD, 11));
        $this->assertSame(2, $this->repository->countMovesOfTribe(self::WORLD, 1));
        $this->assertSame(2, $this->repository->countMovesOfTribe(self::WORLD, 2));
    }

    /**
     * @param Closure(TribeChangeRepository): mixed $query A query on world zz1
     */
    #[DataProvider('queries')]
    public function test_ignores_other_worlds(Closure $query): void
    {
        $this->annMovesFromAlphaToBetaThenLeaves(self::WORLD);
        $expected = $query($this->repository);

        // The same ids in zz0, plus a change. Its partitions come before zz1's,
        // so a query without the world filter finds its rows first.
        World::factory()->create(['wid' => 'zz0']);
        $this->annMovesFromAlphaToBetaThenLeaves('zz0');
        Player::where('wid', 'zz0')->where('id', 10)->update(['tid' => 2, 'timestamp' => '2026-01-13 12:00:00']);

        $this->assertEquals($expected, $query($this->repository));
    }

    public static function queries(): array
    {
        return [
            'ofPlayer' => [fn (TribeChangeRepository $repository) => $repository->ofPlayer(self::WORLD, 10, 1, 12)],
            'ofTribe' => [fn (TribeChangeRepository $repository) => $repository->ofTribe(self::WORLD, 2, 1, 12)],
            'countMovesOfPlayer' => [fn (TribeChangeRepository $repository) => $repository->countMovesOfPlayer(self::WORLD, 10)],
            'countMovesOfTribe' => [fn (TribeChangeRepository $repository) => $repository->countMovesOfTribe(self::WORLD, 2)],
        ];
    }

    /**
     * Ann (player 10) joins Alpha (tribe 1) on the 10th, moves to Beta (tribe 2) on the 11th
     * and leaves it on the 12th: the trigger records 0 -> 1, 1 -> 2 and 2 -> 0
     * @param string $world Name of the world
     */
    private function annMovesFromAlphaToBetaThenLeaves(string $world): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 1, 'name' => 'Alpha']);
        Tribe::factory()->create(['wid' => $world, 'id' => 2, 'name' => 'Beta']);
        Player::factory()->create(['wid' => $world, 'id' => 10, 'name' => 'Ann', 'tid' => 1, 'timestamp' => '2026-01-10 12:00:00']);
        Player::where('wid', $world)->where('id', 10)->update(['tid' => 2, 'timestamp' => '2026-01-11 12:00:00']);
        Player::where('wid', $world)->where('id', 10)->update(['tid' => 0, 'timestamp' => '2026-01-12 12:00:00']);
    }
}
