<?php

namespace Tests\Feature\Repositories;

use App\Models\Player;
use App\Models\PlayerHistory;
use App\Models\Tribe;
use App\Models\World;
use App\Repositories\PlayerRepository;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Every world starts with tribe 0 (Not in tribe) and player 0 (Barbarians).
 * Updating a player stands for a later dump: the trigger copies the new row to the history.
 */
class PlayerRepositoryTest extends RepositoryTestCase
{
    private PlayerRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new PlayerRepository();
    }

    public function test_leaderboard_lists_the_players_by_rank_with_their_tribe_without_the_barbarians(): void
    {
        $this->annGrows(self::WORLD);
        $this->otherPlayers(self::WORLD);

        $page = $this->repository->leaderboard(self::WORLD, '', 1, 12);

        $this->assertSame([10, 11, 12, 13, 14, 15, 16], $this->ids($page));
        $this->assertSame(
            ['rankno' => 1, 'id' => 10, 'name' => 'Ann', 'tid' => 1, 'tname' => 'Alpha', 'villages' => 3, 'points' => 300, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'vp' => 7],
            $page->items()[0]->toArray()
        );
        $this->assertSame('Not in tribe', $page->items()[3]->tname);
    }

    public function test_leaderboard_finds_a_name_ending_in_a_final_sigma(): void
    {
        // Python, PHP and JS lowercase the final Σ to ς, Postgres to σ
        Player::factory()->create(['wid' => self::WORLD, 'id' => 17, 'name' => 'ΝΙΚΟΣ']);

        $this->assertSame([17], $this->ids($this->repository->leaderboard(self::WORLD, 'νικος', 1, 12)));
    }

    public function test_leaderboard_yesterday_takes_the_max_of_every_field(): void
    {
        // Three dumps on the 10th; every column peaks at a different one
        Player::factory([
            'wid' => self::WORLD,
            'id' => 10,
            'rankno' => 2,
            'points' => 250,
            'villages' => 4,
            'offbash' => 5,
            'defbash' => 1,
            'totalbash' => 6,
            'vp' => 3,
            'timestamp' => '2026-01-10 20:00:00',
        ])
            ->withHistory(
                PlayerHistory::factory([
                    'rankno' => 3,
                    'points' => 100,
                    'villages' => 1,
                    'offbash' => 1,
                    'defbash' => 1,
                    'totalbash' => 2,
                    'vp' => 9,
                    'timestamp' => '2026-01-10 06:00:00',
                ]),
                PlayerHistory::factory([
                    'rankno' => 1,
                    'points' => 300,
                    'villages' => 2,
                    'offbash' => 2,
                    'defbash' => 7,
                    'totalbash' => 9,
                    'vp' => 5,
                    'timestamp' => '2026-01-10 14:00:00',
                ]),
            )
            ->create();

        $rows = $this->repository->leaderboardYesterday(self::WORLD, '', 1, 12, '2026-01-10 00:00:00', '2026-01-10 23:00:00');

        // rank and vp from 06:00; points, defbash and totalbash from 14:00; villages and offbash from 20:00
        $this->assertSame(
            [['id' => 10, 'oldrank' => 3, 'oldpoints' => 300, 'oldvillages' => 4, 'oldoffbash' => 5, 'olddefbash' => 7, 'oldtotalbash' => 9, 'oldvp' => 9]],
            $this->arrays($rows)
        );
    }

    public function test_leaderboard_yesterday_ignores_the_changes_after_the_end(): void
    {
        $this->annGrows(self::WORLD);

        $rows = $this->repository->leaderboardYesterday(self::WORLD, '', 1, 12, '2026-01-10 00:00:00', '2026-01-10 13:00:00');

        // Only the row of the 9th: 200 points, 2 villages
        $this->assertSame([[10, 200, 2]], $rows->map(fn ($row) => [$row->id, $row->oldpoints, $row->oldvillages])->all());
    }

    public function test_leaderboard_yesterday_leaves_out_players_whose_last_dump_is_before_the_start(): void
    {
        $this->annGrows(self::WORLD);
        Player::factory()->create(['wid' => self::WORLD, 'id' => 11, 'rankno' => 2, 'timestamp' => '2026-01-10 12:00:00']);

        $rows = $this->repository->leaderboardYesterday(self::WORLD, '', 1, 12, '2026-01-10 13:00:00', '2026-01-10 23:00:00');

        $this->assertSame([10], $rows->pluck('id')->all());
    }

    public function test_leaderboard_yesterday_only_reads_the_players_of_the_page(): void
    {
        $this->annGrows(self::WORLD);
        $this->otherPlayers(self::WORLD);
        $ids = fn (string $filter, int $page, int $items) => $this->repository
            ->leaderboardYesterday(self::WORLD, $filter, $page, $items, '2026-01-10 00:00:00', '2026-01-10 23:00:00')
            ->pluck('id')->sort()->values()->all();

        $this->assertSame([10, 11], $ids('', 1, 2));
        $this->assertSame([12, 13], $ids('', 2, 2));
        $this->assertSame([11, 12], $ids('bo', 1, 12));
    }

    public function test_of_tribe_yesterday_only_reads_the_members_of_the_page(): void
    {
        $this->annGrows(self::WORLD);
        $this->otherPlayers(self::WORLD);
        $ids = fn (int $tid, string $filter, int $page, int $items) => $this->repository
            ->ofTribeYesterday(self::WORLD, $tid, $filter, $page, $items, '2026-01-10 00:00:00', '2026-01-10 23:00:00')
            ->pluck('id')->sort()->values()->all();

        $this->assertSame([10, 11, 12], $ids(1, '', 1, 12));
        $this->assertSame([12], $ids(1, '', 2, 2));
        $this->assertSame([11, 12], $ids(1, 'bo', 1, 12));
        $this->assertSame([13, 14, 15, 16], $ids(0, '', 1, 12));
    }

    public function test_of_tribe_yesterday_gives_the_values_of_leaderboard_yesterday(): void
    {
        $this->annGrows(self::WORLD);

        $this->assertEquals(
            $this->repository->leaderboardYesterday(self::WORLD, '', 1, 12, '2026-01-10 00:00:00', '2026-01-10 23:00:00'),
            $this->repository->ofTribeYesterday(self::WORLD, 1, '', 1, 12, '2026-01-10 00:00:00', '2026-01-10 23:00:00')
        );
    }

    public function test_overview_joins_the_tribe(): void
    {
        $this->annGrows(self::WORLD);

        $this->assertSame(
            ['rankno' => 1, 'name' => 'Ann', 'tid' => 1, 'tname' => 'Alpha', 'points' => 300, 'villages' => 3, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'vp' => 7],
            $this->repository->overview(self::WORLD, 10)->toArray()
        );
        $barbarians = $this->repository->overview(self::WORLD, 0);
        $this->assertSame(['Barbarians', 'Not in tribe'], [$barbarians->name, $barbarians->tname]);
    }

    public function test_hourly_gives_the_graphs_one_point_per_hour(): void
    {
        $this->annGrows(self::WORLD);

        $points = $this->repository->hourly(self::WORLD, 10, CarbonImmutable::parse('2026-01-10 11:30:00'));

        // 12:00 and 13:00 repeat the row of the 9th, 14:00 is the last dump
        $this->assertSame([
            ['points' => 200, 'rankno' => 2, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'timestamp' => '2026-01-10 12:00:00'],
            ['points' => 200, 'rankno' => 2, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'timestamp' => '2026-01-10 13:00:00'],
            ['points' => 300, 'rankno' => 1, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'timestamp' => '2026-01-10 14:00:00'],
        ], $this->arrays($points));
    }

    public function test_daily_villages_reads_the_midnights_after_the_first_row(): void
    {
        $this->annGrows(self::WORLD);

        $this->assertSame([
            ['villages' => 1, 'timestamp' => '2026-01-09 00:00:00'],
            ['villages' => 2, 'timestamp' => '2026-01-10 00:00:00'],
        ], $this->arrays($this->repository->dailyVillages(self::WORLD, 10)));
    }

    public function test_history_lists_the_rows_newest_first_with_the_tribe(): void
    {
        $this->annGrows(self::WORLD);

        $this->assertSame([
            ['tid' => 1, 'new tribe' => 'Alpha', 'villages' => 3, 'points' => 300, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'rankno' => 1, 'vp' => 7, 'timestamp' => '2026-01-10 14:00:00'],
            ['tid' => 1, 'new tribe' => 'Alpha', 'villages' => 2, 'points' => 200, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'rankno' => 2, 'vp' => 0, 'timestamp' => '2026-01-09 12:00:00'],
            ['tid' => 0, 'new tribe' => 'Not in tribe', 'villages' => 1, 'points' => 100, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'rankno' => 2, 'vp' => 0, 'timestamp' => '2026-01-08 12:00:00'],
        ], $this->repository->history(self::WORLD, 10, 1, 4)->getCollection()->toArray());
    }

    public function test_history_pages_carry_the_first_row_of_the_next_page(): void
    {
        $this->annGrows(self::WORLD);
        $timestamps = fn (int $page) => $this->repository->history(self::WORLD, 10, $page, 1)->getCollection()->pluck('timestamp')->all();

        // Pages of 1 row: each page also carries the row of the next page, so the page can show what changed
        $this->assertSame(['2026-01-10 14:00:00', '2026-01-09 12:00:00'], $timestamps(1));
        $this->assertSame(['2026-01-09 12:00:00', '2026-01-08 12:00:00'], $timestamps(2));
        $this->assertSame(['2026-01-08 12:00:00'], $timestamps(3));
        $this->assertSame([], $timestamps(4));
        // The carried rows are not counted
        $this->assertSame(3, $this->repository->history(self::WORLD, 10, 1, 1)->total());
    }

    public function test_the_barbarians_have_no_history(): void
    {
        $page = $this->repository->history(self::WORLD, 0, 1, 12);

        $this->assertSame([], $page->items());
        $this->assertSame(0, $page->total());
    }

    public function test_of_tribe_lists_the_members_by_rank(): void
    {
        $this->annGrows(self::WORLD);
        $this->otherPlayers(self::WORLD);

        $page = $this->repository->ofTribe(self::WORLD, 1, '', 1, 12);

        $this->assertSame([10, 11, 12], $this->ids($page));
        $this->assertSame(
            ['id' => 10, 'name' => 'Ann', 'points' => 300, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'rankno' => 1, 'villages' => 3, 'vp' => 7],
            $page->items()[0]->toArray()
        );
        // Tribe 0 lists the players without a tribe, the Barbarians included
        $this->assertSame([0, 13, 14, 15, 16], $this->ids($this->repository->ofTribe(self::WORLD, 0, '', 1, 12)));
    }

    /**
     * @param Closure(PlayerRepository, string $filter, int $page, int $items): mixed $list A list of players
     * @param int $total Number of players in the list
     */
    #[DataProvider('pages')]
    public function test_list_pages(Closure $list, int $total): void
    {
        $this->annGrows(self::WORLD);
        $this->otherPlayers(self::WORLD);

        $this->assertPages(fn (int $page, int $items) => $list($this->repository, '', $page, $items), $total);
    }

    /**
     * @param Closure(PlayerRepository, string $filter, int $page, int $items): mixed $list A list of players
     */
    #[DataProvider('lists')]
    public function test_list_filters_on_the_lowercase_name(Closure $list): void
    {
        $this->annGrows(self::WORLD);
        $this->otherPlayers(self::WORLD);
        $ids = fn (string $filter) => $this->ids($list($this->repository, $filter, 1, 12));

        $this->assertSame([10], $ids('ann'));
        // The service lowercases the filter, the repository takes it as it is
        $this->assertSame([], $ids('Ann'));
        // %, _ and \ match literally
        $this->assertSame([11], $ids('bo_b'));
        $this->assertSame([], $ids('%'));
        $this->assertSame([], $ids('bo\\_b'));
        $page = $list($this->repository, 'zzz', 1, 12);
        $this->assertSame(0, $page->total());
        $this->assertSame([], $page->items());
    }

    public static function pages(): array
    {
        return [
            'leaderboard' => [fn (PlayerRepository $repository, string $filter, int $page, int $items) => $repository->leaderboard(self::WORLD, $filter, $page, $items), 7],
            'ofTribe' => [fn (PlayerRepository $repository, string $filter, int $page, int $items) => $repository->ofTribe(self::WORLD, 1, $filter, $page, $items), 3],
        ];
    }

    public static function lists(): array
    {
        return [
            'leaderboard' => [fn (PlayerRepository $repository, string $filter, int $page, int $items) => $repository->leaderboard(self::WORLD, $filter, $page, $items)],
            'ofTribe' => [fn (PlayerRepository $repository, string $filter, int $page, int $items) => $repository->ofTribe(self::WORLD, 1, $filter, $page, $items)],
        ];
    }

    public function test_page_links_keep_the_query_string(): void
    {
        $this->annGrows(self::WORLD);
        $this->otherPlayers(self::WORLD);

        $this->app->instance('request', Request::create('/zz1/players?filter=bo&items=1'));
        $this->assertSame('http://localhost/zz1/players?filter=bo&items=1&page=2', $this->repository->leaderboard(self::WORLD, 'bo', 1, 1)->nextPageUrl());

        $this->app->instance('request', Request::create('/zz1/player?id=10&view=history&items=1'));
        $this->assertSame('http://localhost/zz1/player?id=10&view=history&items=1&page=2', $this->repository->history(self::WORLD, 10, 1, 1)->nextPageUrl());
    }

    public function test_top5_lists_the_5_best_players_without_the_barbarians(): void
    {
        $this->annGrows(self::WORLD);
        $this->otherPlayers(self::WORLD);

        $top5 = $this->repository->top5(self::WORLD);

        $this->assertSame([10, 11, 12, 13, 14], $top5->pluck('id')->all());
        $this->assertSame(['rankno' => 1, 'id' => 10, 'name' => 'Ann', 'points' => 300, 'villages' => 3, 'vp' => 7], $top5[0]->toArray());
    }

    public function test_top5_rank_history_rebuilds_the_ranks_of_the_top_5_by_hour(): void
    {
        $this->annGrows(self::WORLD);
        $this->otherPlayers(self::WORLD);

        $rows = collect($this->arrays($this->repository->top5RankHistory(self::WORLD, CarbonImmutable::parse('2026-01-10 11:30:00'))));

        $this->assertSame($rows->pluck('timestamp')->sort()->values()->all(), $rows->pluck('timestamp')->all());
        $this->assertSame([
            ['id' => 10, 'rankno' => 2, 'timestamp' => '2026-01-10 12:00:00'],
            ['id' => 10, 'rankno' => 2, 'timestamp' => '2026-01-10 13:00:00'],
            ['id' => 10, 'rankno' => 1, 'timestamp' => '2026-01-10 14:00:00'],
            ['id' => 11, 'rankno' => 2, 'timestamp' => '2026-01-10 12:00:00'],
            ['id' => 12, 'rankno' => 3, 'timestamp' => '2026-01-10 12:00:00'],
            ['id' => 13, 'rankno' => 4, 'timestamp' => '2026-01-10 12:00:00'],
            ['id' => 14, 'rankno' => 5, 'timestamp' => '2026-01-10 12:00:00'],
        ], $rows->sortBy(['id', 'timestamp'])->values()->all());
    }

    public function test_name_returns_the_name_or_null(): void
    {
        $this->annGrows(self::WORLD);
        Player::factory()->create(['wid' => self::WORLD, 'id' => 17, 'name' => null]);

        $this->assertSame('Ann', $this->repository->name(self::WORLD, 10));
        $this->assertNull($this->repository->name(self::WORLD, 17));
    }

    /**
     * @param Closure(PlayerRepository): mixed $query A query on world zz1
     */
    #[DataProvider('queries')]
    public function test_ignores_other_worlds(Closure $query): void
    {
        $this->annGrows(self::WORLD);
        $this->otherPlayers(self::WORLD);
        $expected = $query($this->repository);

        // The same ids in zz0, with other values. Its partitions come before zz1's,
        // so a query without the world filter finds its rows first.
        World::factory()->create(['wid' => 'zz0']);
        $this->annGrows('zz0');
        $this->otherPlayers('zz0');
        Player::where('wid', 'zz0')->where('id', '<>', 0)->update(['name' => DB::raw("name || ' 2'"), 'nname' => DB::raw("nname || ' 2'"), 'points' => 900, 'rankno' => 2, 'timestamp' => '2026-01-10 16:00:00']);
        Tribe::where('wid', 'zz0')->where('id', 1)->update(['name' => 'Other']);
        // A Boxb only zz0 has, ranked above zz1's
        Player::factory()->create(['wid' => 'zz0', 'id' => 17, 'name' => 'Boxb', 'tid' => 1, 'rankno' => 1]);

        $this->assertEquals($expected, $query($this->repository));
    }

    public static function queries(): array
    {
        return [
            'leaderboard' => [fn (PlayerRepository $repository) => $repository->leaderboard(self::WORLD, '', 1, 12)],
            'leaderboardYesterday' => [fn (PlayerRepository $repository) => $repository->leaderboardYesterday(self::WORLD, 'boxb', 1, 1, '2026-01-10 00:00:00', '2026-01-10 23:00:00')],
            'ofTribeYesterday' => [fn (PlayerRepository $repository) => $repository->ofTribeYesterday(self::WORLD, 1, 'boxb', 1, 1, '2026-01-10 00:00:00', '2026-01-10 23:00:00')],
            'overview' => [fn (PlayerRepository $repository) => $repository->overview(self::WORLD, 10)],
            'hourly' => [fn (PlayerRepository $repository) => $repository->hourly(self::WORLD, 10, CarbonImmutable::parse('2026-01-10 11:30:00'))],
            'dailyVillages' => [fn (PlayerRepository $repository) => $repository->dailyVillages(self::WORLD, 10)],
            'history' => [fn (PlayerRepository $repository) => $repository->history(self::WORLD, 10, 1, 4)],
            'ofTribe' => [fn (PlayerRepository $repository) => $repository->ofTribe(self::WORLD, 1, '', 1, 12)],
            'top5' => [fn (PlayerRepository $repository) => $repository->top5(self::WORLD)],
            'top5RankHistory' => [fn (PlayerRepository $repository) => $repository->top5RankHistory(self::WORLD, CarbonImmutable::parse('2026-01-10 11:30:00'))],
            'name' => [fn (PlayerRepository $repository) => $repository->name(self::WORLD, 10)],
        ];
    }

    /**
     * Alpha (tribe 1). Ann (player 10) appears on the 8th at rank 2 without a tribe,
     * joins Alpha on the 9th, and on the 10th at 14:00 passes to rank 1 with bash
     * points and victory points
     * @param string $world Name of the world
     */
    private function annGrows(string $world): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 1, 'name' => 'Alpha']);
        Player::factory()->create(['wid' => $world, 'id' => 10, 'name' => 'Ann', 'tid' => 0, 'villages' => 1, 'points' => 100, 'rankno' => 2, 'timestamp' => '2026-01-08 12:00:00']);
        Player::where('wid', $world)->where('id', 10)->update(['tid' => 1, 'villages' => 2, 'points' => 200, 'timestamp' => '2026-01-09 12:00:00']);
        Player::where('wid', $world)->where('id', 10)->update([
            'villages' => 3, 'points' => 300, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'rankno' => 1, 'vp' => 7, 'timestamp' => '2026-01-10 14:00:00',
        ]);
    }

    /**
     * Bo_b (11) and Boxb (12) of Alpha at ranks 2 and 3, and Cy13 to Cy16 (13 to 16) without
     * a tribe at ranks 4 to 7; all dumped on the 10th at 12:00. Needs annGrows() for Alpha.
     * @param string $world Name of the world
     */
    private function otherPlayers(string $world): void
    {
        Player::factory()->create(['wid' => $world, 'id' => 11, 'name' => 'Bo_b', 'tid' => 1, 'rankno' => 2, 'timestamp' => '2026-01-10 12:00:00']);
        Player::factory()->create(['wid' => $world, 'id' => 12, 'name' => 'Boxb', 'tid' => 1, 'rankno' => 3, 'timestamp' => '2026-01-10 12:00:00']);
        foreach ([13 => 4, 14 => 5, 15 => 6, 16 => 7] as $id => $rank) {
            Player::factory()->create(['wid' => $world, 'id' => $id, 'name' => "Cy$id", 'tid' => 0, 'rankno' => $rank, 'timestamp' => '2026-01-10 12:00:00']);
        }
    }
}
