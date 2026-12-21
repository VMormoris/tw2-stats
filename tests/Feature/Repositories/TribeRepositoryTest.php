<?php

namespace Tests\Feature\Repositories;

use App\Models\Tribe;
use App\Models\TribeHistory;
use App\Models\World;
use App\Repositories\TribeRepository;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Every world starts with tribe 0 (Not in tribe). Updating a tribe stands for
 * a later dump: the trigger copies the new row to the history.
 */
class TribeRepositoryTest extends RepositoryTestCase
{
    private TribeRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new TribeRepository();
    }

    public function test_leaderboard_lists_the_active_tribes_by_rank(): void
    {
        $this->alphaGrows(self::WORLD);
        $this->otherTribes(self::WORLD);

        $page = $this->repository->leaderboard(self::WORLD, '', 1, 12);

        // Tribe 0 and the disbanded Dead (8) are left out
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], $this->ids($page));
        $this->assertSame(
            ['rankno' => 1, 'id' => 1, 'name' => 'Alpha', 'tag' => 'AL', 'members' => 3, 'villages' => 3, 'points' => 300, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'vp' => 7],
            $page->items()[0]->toArray()
        );
    }

    public function test_leaderboard_pages(): void
    {
        $this->alphaGrows(self::WORLD);
        $this->otherTribes(self::WORLD);

        $this->assertPages(fn (int $page, int $items) => $this->repository->leaderboard(self::WORLD, '', $page, $items), 7);
    }

    public function test_leaderboard_filters_on_the_lowercase_name(): void
    {
        $this->alphaGrows(self::WORLD);
        $this->otherTribes(self::WORLD);
        $ids = fn (string $filter) => $this->ids($this->repository->leaderboard(self::WORLD, $filter, 1, 12));

        $this->assertSame([1], $ids('alpha'));
        // The service lowercases the filter, the repository takes it as it is
        $this->assertSame([], $ids('Alpha'));
        // %, _ and \ match literally
        $this->assertSame([2], $ids('be_ta'));
        $this->assertSame([], $ids('%'));
        $this->assertSame([], $ids('be\\_ta'));
        $page = $this->repository->leaderboard(self::WORLD, 'zzz', 1, 12);
        $this->assertSame(0, $page->total());
        $this->assertSame([], $page->items());
    }

    public function test_max_between_takes_the_max_of_every_field(): void
    {
        // Three dumps on the 10th; every column peaks at a different one
        Tribe::factory([
            'wid' => self::WORLD,
            'id' => 1,
            'rankno' => 2,
            'points' => 250,
            'members' => 2,
            'villages' => 4,
            'offbash' => 5,
            'defbash' => 1,
            'totalbash' => 6,
            'vp' => 3,
            'timestamp' => '2026-01-10 20:00:00',
        ])
            ->withHistory(
                TribeHistory::factory([
                    'rankno' => 3,
                    'points' => 100,
                    'members' => 4,
                    'villages' => 1,
                    'offbash' => 1,
                    'defbash' => 1,
                    'totalbash' => 2,
                    'vp' => 9,
                    'timestamp' => '2026-01-10 06:00:00',
                ]),
                TribeHistory::factory([
                    'rankno' => 1,
                    'points' => 300,
                    'members' => 3,
                    'villages' => 2,
                    'offbash' => 2,
                    'defbash' => 7,
                    'totalbash' => 9,
                    'vp' => 5,
                    'timestamp' => '2026-01-10 14:00:00',
                ]),
            )
            ->create();

        $rows = $this->repository->maxBetween(self::WORLD, [1], '2026-01-10 00:00:00', '2026-01-10 23:00:00');

        // rank, members and vp from 06:00; points, defbash and totalbash from 14:00; villages and offbash from 20:00
        $this->assertSame(
            [['id' => 1, 'oldrank' => 3, 'oldpoints' => 300, 'oldmembers' => 4, 'oldvillages' => 4, 'oldoffbash' => 5, 'olddefbash' => 7, 'oldtotalbash' => 9, 'oldvp' => 9]],
            $this->arrays($rows)
        );
    }

    public function test_max_between_ignores_the_changes_after_the_end(): void
    {
        $this->alphaGrows(self::WORLD);

        $rows = $this->repository->maxBetween(self::WORLD, [1], '2026-01-10 00:00:00', '2026-01-10 13:00:00');

        // Only the row of the 9th: 200 points, 2 members
        $this->assertSame([[1, 200, 2]], $rows->map(fn ($row) => [$row->id, $row->oldpoints, $row->oldmembers])->all());
    }

    public function test_max_between_leaves_out_tribes_whose_last_dump_is_before_the_start(): void
    {
        $this->alphaGrows(self::WORLD);
        Tribe::factory()->create(['wid' => self::WORLD, 'id' => 2, 'rankno' => 2, 'timestamp' => '2026-01-10 12:00:00']);

        $rows = $this->repository->maxBetween(self::WORLD, [1, 2], '2026-01-10 13:00:00', '2026-01-10 23:00:00');

        $this->assertSame([1], $rows->pluck('id')->all());
    }

    public function test_max_between_only_reads_the_given_tribes(): void
    {
        $this->alphaGrows(self::WORLD);
        $this->otherTribes(self::WORLD);
        $ids = fn (array $ids) => $this->repository->maxBetween(self::WORLD, $ids, '2026-01-10 00:00:00', '2026-01-10 23:00:00')
            ->pluck('id')->sort()->values()->all();

        $this->assertSame([2, 3], $ids([2, 3]));
        $this->assertSame([], $ids([]));
    }

    public function test_overview_returns_the_current_values(): void
    {
        $this->alphaGrows(self::WORLD);

        $this->assertSame(
            ['rankno' => 1, 'name' => 'Alpha', 'points' => 300, 'members' => 3, 'villages' => 3, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'vp' => 7],
            $this->repository->overview(self::WORLD, 1)->toArray()
        );
        $this->assertSame('Not in tribe', $this->repository->overview(self::WORLD, 0)->name);
    }

    public function test_hourly_gives_the_graphs_one_point_per_hour(): void
    {
        $this->alphaGrows(self::WORLD);

        $points = $this->repository->hourly(self::WORLD, 1, CarbonImmutable::parse('2026-01-10 11:30:00'));

        // 12:00 and 13:00 repeat the row of the 9th, 14:00 is the last dump
        $this->assertSame([
            ['points' => 200, 'rankno' => 2, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'timestamp' => '2026-01-10 12:00:00'],
            ['points' => 200, 'rankno' => 2, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'timestamp' => '2026-01-10 13:00:00'],
            ['points' => 300, 'rankno' => 1, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'timestamp' => '2026-01-10 14:00:00'],
        ], $this->arrays($points));
    }

    public function test_daily_villages_reads_the_midnights_after_the_first_row(): void
    {
        $this->alphaGrows(self::WORLD);

        $this->assertSame([
            ['villages' => 1, 'timestamp' => '2026-01-09 00:00:00'],
            ['villages' => 2, 'timestamp' => '2026-01-10 00:00:00'],
        ], $this->arrays($this->repository->dailyVillages(self::WORLD, 1)));
    }

    public function test_history_lists_the_rows_newest_first(): void
    {
        $this->alphaGrows(self::WORLD);

        $this->assertSame([
            ['tid' => 1, 'members' => 3, 'villages' => 3, 'points' => 300, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'rankno' => 1, 'vp' => 7, 'timestamp' => '2026-01-10 14:00:00'],
            ['tid' => 1, 'members' => 2, 'villages' => 2, 'points' => 200, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'rankno' => 2, 'vp' => 0, 'timestamp' => '2026-01-09 12:00:00'],
            ['tid' => 1, 'members' => 1, 'villages' => 1, 'points' => 100, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'rankno' => 2, 'vp' => 0, 'timestamp' => '2026-01-08 12:00:00'],
        ], $this->repository->history(self::WORLD, 1, 1, 4)->getCollection()->toArray());
    }

    public function test_history_pages_carry_the_first_row_of_the_next_page(): void
    {
        $this->alphaGrows(self::WORLD);
        $timestamps = fn (int $page) => $this->repository->history(self::WORLD, 1, $page, 1)->getCollection()->pluck('timestamp')->all();

        // Pages of 1 row: each page also carries the row of the next page, so the page can show what changed
        $this->assertSame(['2026-01-10 14:00:00', '2026-01-09 12:00:00'], $timestamps(1));
        $this->assertSame(['2026-01-09 12:00:00', '2026-01-08 12:00:00'], $timestamps(2));
        $this->assertSame(['2026-01-08 12:00:00'], $timestamps(3));
        $this->assertSame([], $timestamps(4));
        // The carried rows are not counted
        $this->assertSame(3, $this->repository->history(self::WORLD, 1, 1, 1)->total());
    }

    public function test_tribe_0_has_no_history(): void
    {
        $page = $this->repository->history(self::WORLD, 0, 1, 12);

        $this->assertSame([], $page->items());
        $this->assertSame(0, $page->total());
    }

    public function test_top5_lists_the_5_best_active_tribes(): void
    {
        $this->alphaGrows(self::WORLD);
        $this->otherTribes(self::WORLD);

        $top5 = $this->repository->top5(self::WORLD);

        // The disbanded Dead (8), ranked 5, is left out
        $this->assertSame([1, 2, 3, 4, 5], $top5->pluck('id')->all());
        $this->assertSame(['rankno' => 1, 'id' => 1, 'name' => 'Alpha', 'points' => 300, 'members' => 3, 'villages' => 3, 'vp' => 7], $top5[0]->toArray());
    }

    public function test_top5_rank_history_rebuilds_the_ranks_of_the_tribes_ranked_5_or_better(): void
    {
        $this->alphaGrows(self::WORLD);
        $this->otherTribes(self::WORLD);

        $rows = collect($this->arrays($this->repository->top5RankHistory(self::WORLD, CarbonImmutable::parse('2026-01-10 11:30:00'))));

        $this->assertSame($rows->pluck('timestamp')->sort()->values()->all(), $rows->pluck('timestamp')->all());
        // Only the rank is checked, so the disbanded Dead (8) is in, at rank 5
        $this->assertSame([
            ['id' => 1, 'rankno' => 2, 'timestamp' => '2026-01-10 12:00:00'],
            ['id' => 1, 'rankno' => 2, 'timestamp' => '2026-01-10 13:00:00'],
            ['id' => 1, 'rankno' => 1, 'timestamp' => '2026-01-10 14:00:00'],
            ['id' => 2, 'rankno' => 2, 'timestamp' => '2026-01-10 12:00:00'],
            ['id' => 3, 'rankno' => 3, 'timestamp' => '2026-01-10 12:00:00'],
            ['id' => 4, 'rankno' => 4, 'timestamp' => '2026-01-10 12:00:00'],
            ['id' => 8, 'rankno' => 5, 'timestamp' => '2026-01-10 12:00:00'],
        ], $rows->sortBy(['id', 'timestamp'])->values()->all());
    }

    public function test_name_returns_the_name(): void
    {
        $this->alphaGrows(self::WORLD);

        $this->assertSame('Alpha', $this->repository->name(self::WORLD, 1));
        $this->assertSame('Not in tribe', $this->repository->name(self::WORLD, 0));
    }

    /**
     * @param Closure(TribeRepository): mixed $lookup A lookup of an id world zz1 does not have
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
            'overview' => [fn (TribeRepository $repository) => $repository->overview(self::WORLD, 99)],
            'name' => [fn (TribeRepository $repository) => $repository->name(self::WORLD, 99)],
        ];
    }

    /**
     * @param Closure(TribeRepository): mixed $query A query on world zz1
     */
    #[DataProvider('queries')]
    public function test_ignores_other_worlds(Closure $query): void
    {
        $this->alphaGrows(self::WORLD);
        $this->otherTribes(self::WORLD);
        $expected = $query($this->repository);

        // The same ids in zz0, with other values. Its partitions come before zz1's,
        // so a query without the world filter finds its rows first.
        World::factory()->create(['wid' => 'zz0']);
        $this->alphaGrows('zz0');
        $this->otherTribes('zz0');
        Tribe::where('wid', 'zz0')->where('id', '<>', 0)->update(['name' => 'Zeta', 'nname' => 'zeta', 'points' => 900, 'rankno' => 1, 'timestamp' => '2026-01-10 16:00:00']);
        // A Bexta only zz0 has, ranked above zz1's
        Tribe::factory()->create(['wid' => 'zz0', 'id' => 9, 'name' => 'Bexta', 'rankno' => 1]);

        $this->assertEquals($expected, $query($this->repository));
    }

    public static function queries(): array
    {
        return [
            'leaderboard' => [fn (TribeRepository $repository) => $repository->leaderboard(self::WORLD, '', 1, 12)],
            'maxBetween' => [fn (TribeRepository $repository) => $repository->maxBetween(self::WORLD, [1, 3], '2026-01-10 00:00:00', '2026-01-10 23:00:00')],
            'overview' => [fn (TribeRepository $repository) => $repository->overview(self::WORLD, 1)],
            'hourly' => [fn (TribeRepository $repository) => $repository->hourly(self::WORLD, 1, CarbonImmutable::parse('2026-01-10 11:30:00'))],
            'dailyVillages' => [fn (TribeRepository $repository) => $repository->dailyVillages(self::WORLD, 1)],
            'history' => [fn (TribeRepository $repository) => $repository->history(self::WORLD, 1, 1, 4)],
            'top5' => [fn (TribeRepository $repository) => $repository->top5(self::WORLD)],
            'top5RankHistory' => [fn (TribeRepository $repository) => $repository->top5RankHistory(self::WORLD, CarbonImmutable::parse('2026-01-10 11:30:00'))],
            'name' => [fn (TribeRepository $repository) => $repository->name(self::WORLD, 1)],
        ];
    }

    /**
     * Alpha (tribe 1) appears on the 8th at rank 2, grows on the 9th, and on the 10th
     * at 14:00 passes to rank 1 with bash points and victory points
     * @param string $world Name of the world
     */
    private function alphaGrows(string $world): void
    {
        Tribe::factory([
            'wid' => $world,
            'id' => 1,
            'name' => 'Alpha',
            'tag' => 'AL',
            'members' => 3,
            'villages' => 3,
            'points' => 300,
            'offbash' => 5,
            'defbash' => 6,
            'totalbash' => 11,
            'rankno' => 1,
            'vp' => 7,
            'timestamp' => '2026-01-10 14:00:00',
        ])
            ->withHistory(
                TribeHistory::factory([
                    'members' => 1,
                    'villages' => 1,
                    'points' => 100,
                    'rankno' => 2,
                    'timestamp' => '2026-01-08 12:00:00'
                ]),
                TribeHistory::factory([
                    'members' => 2,
                    'villages' => 2,
                    'points' => 200,
                    'rankno' => 2,
                    'timestamp' => '2026-01-09 12:00:00'
                ]),
            )
            ->create();
    }

    /**
     * Be_ta (2) and Bexta (3) at ranks 2 and 3, Cy4 to Cy7 (4 to 7) at ranks 4 and 6 to 8,
     * and Dead (8), disbanded, keeping its old rank 5; all dumped on the 10th at 12:00
     * @param string $world Name of the world
     */
    private function otherTribes(string $world): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 2, 'name' => 'Be_ta', 'rankno' => 2, 'timestamp' => '2026-01-10 12:00:00']);
        Tribe::factory()->create(['wid' => $world, 'id' => 3, 'name' => 'Bexta', 'rankno' => 3, 'timestamp' => '2026-01-10 12:00:00']);
        foreach ([4 => 4, 5 => 6, 6 => 7, 7 => 8] as $id => $rank) {
            Tribe::factory()->create(['wid' => $world, 'id' => $id, 'name' => "Cy$id", 'rankno' => $rank, 'timestamp' => '2026-01-10 12:00:00']);
        }
        Tribe::factory()->create(['wid' => $world, 'id' => 8, 'name' => 'Dead', 'rankno' => 5, 'active' => false, 'timestamp' => '2026-01-10 12:00:00']);
    }
}
