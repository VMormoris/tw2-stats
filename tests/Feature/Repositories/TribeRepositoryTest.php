<?php

namespace Tests\Feature\Repositories;

use App\Models\Tribe;
use App\Models\World;
use App\Repositories\TribeRepository;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;

class TribeRepositoryTest extends RepositoryTestCase
{
    private TribeRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new TribeRepository();
        $this->fixture(self::WORLD, '');
    }

    /**
     * Active tribes 1 to 7 are ranked 1 to 4 and 6 to 8, the inactive tribe 8 is ranked 5.
     * Tribe 1 appears on the 8th, grows on the 9th and passes from rank 2 to rank 1
     * on the 10th at 14:00; the others appear on the 10th at 12:00
     * @param string $world Name of the world
     * @param string $suffix Added to every name
     */
    private function fixture(string $world, string $suffix): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 1, 'name' => "Alpha$suffix", 'tag' => 'AL', 'members' => 1, 'villages' => 1, 'points' => 100, 'rankno' => 2, 'timestamp' => '2026-01-08 12:00:00']);
        Tribe::where('wid', $world)->where('id', 1)->update(['members' => 2, 'villages' => 2, 'points' => 200, 'timestamp' => '2026-01-09 12:00:00']);
        Tribe::where('wid', $world)->where('id', 1)->update([
            'members' => 3, 'villages' => 3, 'points' => 300, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'rankno' => 1, 'vp' => 7, 'timestamp' => '2026-01-10 14:00:00',
        ]);
        Tribe::factory()->create(['wid' => $world, 'id' => 2, 'name' => "Be_ta$suffix", 'rankno' => 2]);
        Tribe::factory()->create(['wid' => $world, 'id' => 3, 'name' => "Bexta$suffix", 'rankno' => 3]);
        foreach ([4 => 4, 5 => 6, 6 => 7, 7 => 8] as $id => $rank) {
            Tribe::factory()->create(['wid' => $world, 'id' => $id, 'name' => "Cy$id$suffix", 'rankno' => $rank]);
        }
        Tribe::factory()->create(['wid' => $world, 'id' => 8, 'name' => "Dead$suffix", 'rankno' => 5, 'active' => false]);
    }

    public function test_leaderboard_lists_the_active_tribes_by_rank(): void
    {
        $page = $this->repository->leaderboard(self::WORLD, '', 1, 12);

        $this->assertSame([1, 2, 3, 4, 5, 6, 7], array_column($this->rows($page, ['id']), 'id'));
        $this->assertSame(
            ['rankno' => 1, 'id' => 1, 'name' => 'Alpha', 'tag' => 'AL', 'members' => 3, 'villages' => 3, 'points' => 300, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'vp' => 7],
            $page->items()[0]->toArray()
        );
    }

    public function test_leaderboard_yesterday_takes_the_max_of_every_field_with_the_carried_in_row(): void
    {
        // The row of the 9th carries in rank 2, the change at 14:00 brings 300 points
        $this->assertSame(
            [['id' => 1, 'oldrank' => 2, 'oldpoints' => 300, 'oldmembers' => 3, 'oldvillages' => 3, 'oldoffbash' => 5, 'olddefbash' => 6, 'oldtotalbash' => 11, 'oldvp' => 7]],
            json_decode(json_encode($this->repository->leaderboardYesterday(self::WORLD, 'alpha', 1, 12, '2026-01-10 00:00:00', '2026-01-10 23:00:00')), true)
        );
    }

    public function test_leaderboard_yesterday_ignores_the_changes_after_the_end(): void
    {
        $rows = $this->repository->leaderboardYesterday(self::WORLD, 'alpha', 1, 12, '2026-01-10 00:00:00', '2026-01-10 13:00:00');

        $this->assertSame([[1, 200, 2]], $rows->map(fn ($row) => [$row->id, $row->oldpoints, $row->oldmembers])->all());
    }

    public function test_leaderboard_yesterday_leaves_out_tribes_whose_last_dump_is_before_the_start(): void
    {
        // Tribes 2 to 8 were last dumped at 12:00
        $rows = $this->repository->leaderboardYesterday(self::WORLD, '', 1, 12, '2026-01-10 13:00:00', '2026-01-10 23:00:00');

        $this->assertSame([1], $rows->pluck('id')->all());
    }

    public function test_leaderboard_yesterday_only_reads_the_tribes_of_the_page(): void
    {
        $ids = fn (string $filter, int $page, int $items) => $this->repository
            ->leaderboardYesterday(self::WORLD, $filter, $page, $items, '2026-01-10 00:00:00', '2026-01-10 23:00:00')
            ->pluck('id')->sort()->values()->all();

        $this->assertSame([1, 2], $ids('', 1, 2));
        // The inactive tribe 8 is left out of the pages
        $this->assertSame([4, 5, 6], $ids('', 2, 3));
        $this->assertSame([2, 3], $ids('be', 1, 12));
    }

    public function test_overview_returns_the_current_values(): void
    {
        $this->assertSame(
            ['rankno' => 1, 'name' => 'Alpha', 'points' => 300, 'members' => 3, 'villages' => 3, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'vp' => 7],
            $this->repository->overview(self::WORLD, 1)->toArray()
        );
        $this->assertSame('Not in tribe', $this->repository->overview(self::WORLD, 0)->name);
    }

    public function test_hourly_carries_the_values_forward_to_the_last_dump(): void
    {
        $this->assertSame([
            ['points' => 200, 'rankno' => 2, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'timestamp' => '2026-01-10 12:00:00'],
            ['points' => 200, 'rankno' => 2, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'timestamp' => '2026-01-10 13:00:00'],
            ['points' => 300, 'rankno' => 1, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'timestamp' => '2026-01-10 14:00:00'],
        ], json_decode(json_encode($this->repository->hourly(self::WORLD, 1, CarbonImmutable::parse('2026-01-10 11:30:00'))), true));
    }

    public function test_daily_villages_reads_the_midnights_after_the_first_row(): void
    {
        $this->assertSame([
            ['villages' => 1, 'timestamp' => '2026-01-09 00:00:00'],
            ['villages' => 2, 'timestamp' => '2026-01-10 00:00:00'],
        ], json_decode(json_encode($this->repository->dailyVillages(self::WORLD, 1)), true));
    }

    public function test_history_lists_the_rows_newest_first(): void
    {
        $this->assertSame([
            ['tid' => 1, 'members' => 3, 'villages' => 3, 'points' => 300, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'rankno' => 1, 'vp' => 7, 'timestamp' => '2026-01-10 14:00:00'],
            ['tid' => 1, 'members' => 2, 'villages' => 2, 'points' => 200, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'rankno' => 2, 'vp' => 0, 'timestamp' => '2026-01-09 12:00:00'],
            ['tid' => 1, 'members' => 1, 'villages' => 1, 'points' => 100, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'rankno' => 2, 'vp' => 0, 'timestamp' => '2026-01-08 12:00:00'],
        ], $this->repository->history(self::WORLD, 1, 1, 4)->getCollection()->toArray());
    }

    public function test_history_pages_carry_the_first_row_of_the_next_page(): void
    {
        $timestamps = fn ($page) => $this->repository->history(self::WORLD, 1, $page, 1)->getCollection()->pluck('timestamp')->all();

        $this->assertSame(['2026-01-10 14:00:00', '2026-01-09 12:00:00'], $timestamps(1));
        $this->assertSame(['2026-01-09 12:00:00', '2026-01-08 12:00:00'], $timestamps(2));
        $this->assertSame(['2026-01-08 12:00:00'], $timestamps(3));
        $this->assertSame([], $timestamps(4));
        $this->assertSame(3, $this->repository->history(self::WORLD, 1, 1, 1)->total());
    }

    public function test_tribe_0_has_no_history(): void
    {
        $page = $this->repository->history(self::WORLD, 0, 1, 12);
        $this->assertSame([], $page->items());
        $this->assertSame(0, $page->total());
    }

    public function test_leaderboard_pages(): void
    {
        $this->assertPages(fn ($page, $items) => $this->repository->leaderboard(self::WORLD, '', $page, $items), 7);
    }

    public function test_leaderboard_filters_on_the_names_ignoring_case(): void
    {
        $ids = fn (string $filter) => array_column($this->rows($this->repository->leaderboard(self::WORLD, $filter, 1, 12), ['id']), 'id');

        $this->assertSame([1], $ids('alpha'));
        $this->assertSame([1], $ids('Alpha'));
        // %, _ and \ match literally
        $this->assertSame([2], $ids('be_ta'));
        $this->assertSame([], $ids('%'));
        $this->assertSame([], $ids('be\\_ta'));
        $page = $this->repository->leaderboard(self::WORLD, 'zzz', 1, 12);
        $this->assertSame(0, $page->total());
        $this->assertSame([], $page->items());
    }

    public function test_top5_lists_the_5_best_active_tribes(): void
    {
        $top5 = $this->repository->top5(self::WORLD);

        $this->assertSame([1, 2, 3, 4, 5], $top5->pluck('id')->all());
        $this->assertSame(['rankno' => 1, 'id' => 1, 'name' => 'Alpha', 'points' => 300, 'members' => 3, 'villages' => 3, 'vp' => 7], $top5[0]->toArray());
    }

    public function test_top5_rank_history_rebuilds_the_ranks_of_the_tribes_ranked_5_or_better(): void
    {
        $rows = collect(json_decode(json_encode($this->repository->top5RankHistory(self::WORLD, CarbonImmutable::parse('2026-01-10 11:30:00'))), true));

        $this->assertSame($rows->pluck('timestamp')->sort()->values()->all(), $rows->pluck('timestamp')->all());
        // The inactive tribe 8 is ranked 5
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
        $this->assertSame('Alpha', $this->repository->name(self::WORLD, 1));
        $this->assertSame('Not in tribe', $this->repository->name(self::WORLD, 0));
    }

    #[DataProvider('methods')]
    public function test_ignores_other_worlds(string $method, array $args): void
    {
        $expected = json_encode($this->repository->$method(self::WORLD, ...$args));
        World::factory()->create(['wid' => 'zz2']);
        $this->fixture('zz2', ' 2');
        Tribe::where('wid', 'zz2')->update(['points' => 900, 'rankno' => 1, 'active' => true, 'timestamp' => '2026-01-10 16:00:00']);

        $this->assertSame($expected, json_encode($this->repository->$method(self::WORLD, ...$args)));
    }

    public static function methods(): array
    {
        return [
            'leaderboard' => ['leaderboard', ['', 1, 12]],
            'leaderboardYesterday' => ['leaderboardYesterday', ['alpha', 1, 12, '2026-01-10 00:00:00', '2026-01-10 23:00:00']],
            'overview' => ['overview', [1]],
            'hourly' => ['hourly', [1, CarbonImmutable::parse('2026-01-10 11:30:00')]],
            'dailyVillages' => ['dailyVillages', [1]],
            'history' => ['history', [1, 1, 4]],
            'top5' => ['top5', []],
            'top5RankHistory' => ['top5RankHistory', [CarbonImmutable::parse('2026-01-10 11:30:00')]],
            'name' => ['name', [1]],
        ];
    }
}
