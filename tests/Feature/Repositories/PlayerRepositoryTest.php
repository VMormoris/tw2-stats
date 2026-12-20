<?php

namespace Tests\Feature\Repositories;

use App\Models\Player;
use App\Models\Tribe;
use App\Models\World;
use App\Repositories\PlayerRepository;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;

class PlayerRepositoryTest extends RepositoryTestCase
{
    private PlayerRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new PlayerRepository();
        $this->fixture(self::WORLD, '');
    }

    /**
     * Players 10 to 16 are ranked 1 to 7; 10 to 12 are in tribe 1, the rest in no tribe.
     * Player 10 starts without a tribe on the 8th, joins tribe 1 on the 9th and
     * passes from rank 2 to rank 1 on the 10th at 14:00; the others appear on the
     * 10th at 12:00
     * @param string $world Name of the world
     * @param string $suffix Added to every name
     */
    private function fixture(string $world, string $suffix): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 1, 'name' => "Alpha$suffix"]);

        Player::factory()->create(['wid' => $world, 'id' => 10, 'name' => "Ann$suffix", 'villages' => 1, 'points' => 100, 'rankno' => 2, 'timestamp' => '2026-01-08 12:00:00']);
        Player::where('wid', $world)->where('id', 10)->update(['tid' => 1, 'villages' => 2, 'points' => 200, 'timestamp' => '2026-01-09 12:00:00']);
        Player::where('wid', $world)->where('id', 10)->update([
            'villages' => 3, 'points' => 300, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'rankno' => 1, 'vp' => 7, 'timestamp' => '2026-01-10 14:00:00',
        ]);
        Player::factory()->create(['wid' => $world, 'id' => 11, 'name' => "Bo_b$suffix", 'tid' => 1, 'rankno' => 2]);
        Player::factory()->create(['wid' => $world, 'id' => 12, 'name' => "Boxb$suffix", 'tid' => 1, 'rankno' => 3]);
        foreach ([13, 14, 15, 16] as $rank => $id) {
            Player::factory()->create(['wid' => $world, 'id' => $id, 'name' => "Cy$id$suffix", 'rankno' => $rank + 4]);
        }
    }

    public function test_leaderboard_lists_the_players_by_rank_with_their_tribe_without_the_barbarians(): void
    {
        $page = $this->repository->leaderboard(self::WORLD, '', 1, 12);

        $this->assertSame([10, 11, 12, 13, 14, 15, 16], array_column($this->rows($page, ['id']), 'id'));
        $this->assertSame(
            ['rankno' => 1, 'id' => 10, 'name' => 'Ann', 'tid' => 1, 'tname' => 'Alpha', 'villages' => 3, 'points' => 300, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'vp' => 7],
            $page->items()[0]->toArray()
        );
        $this->assertSame('Not in tribe', $page->items()[3]->tname);
    }

    public function test_leaderboard_yesterday_takes_the_max_of_every_field_with_the_carried_in_row(): void
    {
        // The row of the 9th carries in rank 2, the change at 14:00 brings 300 points
        $this->assertSame(
            [['id' => 10, 'oldrank' => 2, 'oldpoints' => 300, 'oldvillages' => 3, 'oldoffbash' => 5, 'olddefbash' => 6, 'oldtotalbash' => 11, 'oldvp' => 7]],
            json_decode(json_encode($this->repository->leaderboardYesterday(self::WORLD, 'ann', 1, 12, '2026-01-10 00:00:00', '2026-01-10 23:00:00')), true)
        );
    }

    public function test_leaderboard_yesterday_ignores_the_changes_after_the_end(): void
    {
        $rows = $this->repository->leaderboardYesterday(self::WORLD, 'ann', 1, 12, '2026-01-10 00:00:00', '2026-01-10 13:00:00');

        $this->assertSame([[10, 200, 2]], $rows->map(fn ($row) => [$row->id, $row->oldpoints, $row->oldvillages])->all());
    }

    public function test_leaderboard_yesterday_leaves_out_players_whose_last_dump_is_before_the_start(): void
    {
        // Players 11 to 16 were last dumped at 12:00
        $rows = $this->repository->leaderboardYesterday(self::WORLD, '', 1, 12, '2026-01-10 13:00:00', '2026-01-10 23:00:00');

        $this->assertSame([10], $rows->pluck('id')->all());
    }

    public function test_leaderboard_yesterday_only_reads_the_players_of_the_page(): void
    {
        $ids = fn (string $filter, int $page, int $items) => $this->repository
            ->leaderboardYesterday(self::WORLD, $filter, $page, $items, '2026-01-10 00:00:00', '2026-01-10 23:00:00')
            ->pluck('id')->sort()->values()->all();

        $this->assertSame([10, 11], $ids('', 1, 2));
        $this->assertSame([12, 13], $ids('', 2, 2));
        $this->assertSame([11, 12], $ids('bo', 1, 12));
    }

    public function test_of_tribe_yesterday_only_reads_the_members_of_the_page(): void
    {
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
        $this->assertEquals(
            $this->repository->leaderboardYesterday(self::WORLD, 'ann', 1, 12, '2026-01-10 00:00:00', '2026-01-10 23:00:00'),
            $this->repository->ofTribeYesterday(self::WORLD, 1, 'ann', 1, 12, '2026-01-10 00:00:00', '2026-01-10 23:00:00')
        );
    }

    public function test_overview_joins_the_tribe(): void
    {
        $this->assertSame(
            ['rankno' => 1, 'name' => 'Ann', 'tid' => 1, 'tname' => 'Alpha', 'points' => 300, 'villages' => 3, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'vp' => 7],
            $this->repository->overview(self::WORLD, 10)->toArray()
        );
        $barbarians = $this->repository->overview(self::WORLD, 0);
        $this->assertSame(['Barbarians', 'Not in tribe'], [$barbarians->name, $barbarians->tname]);
    }

    public function test_hourly_carries_the_values_forward_to_the_last_dump(): void
    {
        $this->assertSame([
            ['points' => 200, 'rankno' => 2, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'timestamp' => '2026-01-10 12:00:00'],
            ['points' => 200, 'rankno' => 2, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'timestamp' => '2026-01-10 13:00:00'],
            ['points' => 300, 'rankno' => 1, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'timestamp' => '2026-01-10 14:00:00'],
        ], json_decode(json_encode($this->repository->hourly(self::WORLD, 10, CarbonImmutable::parse('2026-01-10 11:30:00'))), true));
    }

    public function test_daily_villages_reads_the_midnights_after_the_first_row(): void
    {
        $this->assertSame([
            ['villages' => 1, 'timestamp' => '2026-01-09 00:00:00'],
            ['villages' => 2, 'timestamp' => '2026-01-10 00:00:00'],
        ], json_decode(json_encode($this->repository->dailyVillages(self::WORLD, 10)), true));
    }

    public function test_history_lists_the_rows_newest_first_with_the_tribe(): void
    {
        $this->assertSame([
            ['tid' => 1, 'new tribe' => 'Alpha', 'villages' => 3, 'points' => 300, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'rankno' => 1, 'vp' => 7, 'timestamp' => '2026-01-10 14:00:00'],
            ['tid' => 1, 'new tribe' => 'Alpha', 'villages' => 2, 'points' => 200, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'rankno' => 2, 'vp' => 0, 'timestamp' => '2026-01-09 12:00:00'],
            ['tid' => 0, 'new tribe' => 'Not in tribe', 'villages' => 1, 'points' => 100, 'offbash' => 0, 'defbash' => 0, 'totalbash' => 0, 'rankno' => 2, 'vp' => 0, 'timestamp' => '2026-01-08 12:00:00'],
        ], $this->repository->history(self::WORLD, 10, 1, 4)->getCollection()->toArray());
    }

    public function test_history_pages_carry_the_first_row_of_the_next_page(): void
    {
        $timestamps = fn ($page) => $this->repository->history(self::WORLD, 10, $page, 1)->getCollection()->pluck('timestamp')->all();

        $this->assertSame(['2026-01-10 14:00:00', '2026-01-09 12:00:00'], $timestamps(1));
        $this->assertSame(['2026-01-09 12:00:00', '2026-01-08 12:00:00'], $timestamps(2));
        $this->assertSame(['2026-01-08 12:00:00'], $timestamps(3));
        $this->assertSame([], $timestamps(4));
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
        $page = $this->repository->ofTribe(self::WORLD, 1, '', 1, 12);

        $this->assertSame([10, 11, 12], array_column($this->rows($page, ['id']), 'id'));
        $this->assertSame(
            ['id' => 10, 'name' => 'Ann', 'points' => 300, 'offbash' => 5, 'defbash' => 6, 'totalbash' => 11, 'rankno' => 1, 'villages' => 3, 'vp' => 7],
            $page->items()[0]->toArray()
        );
        $this->assertSame([0, 13, 14, 15, 16], array_column($this->rows($this->repository->ofTribe(self::WORLD, 0, '', 1, 12), ['id']), 'id'));
    }

    #[DataProvider('pages')]
    public function test_list_pages(string $method, array $args, int $total): void
    {
        $this->assertPages(fn ($page, $items) => $this->repository->$method(self::WORLD, ...$args, ...['', $page, $items]), $total);
    }

    #[DataProvider('lists')]
    public function test_list_filters_on_the_lowercase_name(string $method, array $args): void
    {
        $ids = fn (string $filter) => array_column($this->rows($this->repository->$method(self::WORLD, ...$args, ...[$filter, 1, 12]), ['id']), 'id');

        $this->assertSame([10], $ids('ann'));
        $this->assertSame([], $ids('Ann'));
        // %, _ and \ match literally
        $this->assertSame([11], $ids('bo_b'));
        $this->assertSame([], $ids('%'));
        $this->assertSame([], $ids('bo\\_b'));
        $page = $this->repository->$method(self::WORLD, ...$args, ...['zzz', 1, 12]);
        $this->assertSame(0, $page->total());
        $this->assertSame([], $page->items());
    }

    public static function pages(): array
    {
        return [
            'leaderboard' => ['leaderboard', [], 7],
            'ofTribe' => ['ofTribe', [1], 3],
        ];
    }

    public function test_page_links_keep_the_query_string(): void
    {
        $this->app->instance('request', Request::create('/zz1/players?filter=bo&items=1'));
        $this->assertSame('http://localhost/zz1/players?filter=bo&items=1&page=2', $this->repository->leaderboard(self::WORLD, 'bo', 1, 1)->nextPageUrl());

        $this->app->instance('request', Request::create('/zz1/player?id=10&view=history&items=1'));
        $this->assertSame('http://localhost/zz1/player?id=10&view=history&items=1&page=2', $this->repository->history(self::WORLD, 10, 1, 1)->nextPageUrl());
    }

    public function test_leaderboard_finds_a_name_ending_in_a_final_sigma(): void
    {
        // Python, PHP and JS lowercase the final Σ to ς, Postgres to σ
        Player::factory()->create(['id' => 17, 'name' => 'ΝΙΚΟΣ', 'rankno' => 8]);

        $ids = array_column($this->rows($this->repository->leaderboard(self::WORLD, 'νικος', 1, 12), ['id']), 'id');
        $this->assertSame([17], $ids);
    }

    public static function lists(): array
    {
        return [
            'leaderboard' => ['leaderboard', []],
            'ofTribe' => ['ofTribe', [1]],
        ];
    }

    public function test_top5_lists_the_5_best_players_without_the_barbarians(): void
    {
        $top5 = $this->repository->top5(self::WORLD);

        $this->assertSame([10, 11, 12, 13, 14], $top5->pluck('id')->all());
        $this->assertSame(['rankno' => 1, 'id' => 10, 'name' => 'Ann', 'points' => 300, 'villages' => 3, 'vp' => 7], $top5[0]->toArray());
    }

    public function test_top5_rank_history_rebuilds_the_ranks_of_the_top_5_by_hour(): void
    {
        $rows = collect(json_decode(json_encode($this->repository->top5RankHistory(self::WORLD, CarbonImmutable::parse('2026-01-10 11:30:00'))), true));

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
        Player::factory()->create(['id' => 17, 'name' => null, 'rankno' => 8]);

        $this->assertSame('Ann', $this->repository->name(self::WORLD, 10));
        $this->assertNull($this->repository->name(self::WORLD, 17));
    }

    #[DataProvider('methods')]
    public function test_ignores_other_worlds(string $method, array $args): void
    {
        $expected = json_encode($this->repository->$method(self::WORLD, ...$args));
        World::factory()->create(['wid' => 'zz2']);
        $this->fixture('zz2', ' 2');
        Player::where('wid', 'zz2')->update(['points' => 900, 'rankno' => 1, 'timestamp' => '2026-01-10 16:00:00']);
        Tribe::where('wid', 'zz2')->update(['name' => 'Other']);

        $this->assertSame($expected, json_encode($this->repository->$method(self::WORLD, ...$args)));
    }

    public static function methods(): array
    {
        return [
            'leaderboard' => ['leaderboard', ['', 1, 12]],
            'leaderboardYesterday' => ['leaderboardYesterday', ['ann', 1, 12, '2026-01-10 00:00:00', '2026-01-10 23:00:00']],
            'ofTribeYesterday' => ['ofTribeYesterday', [1, '', 1, 12, '2026-01-10 00:00:00', '2026-01-10 23:00:00']],
            'overview' => ['overview', [10]],
            'hourly' => ['hourly', [10, CarbonImmutable::parse('2026-01-10 11:30:00')]],
            'dailyVillages' => ['dailyVillages', [10]],
            'history' => ['history', [10, 1, 4]],
            'ofTribe' => ['ofTribe', [1, '', 1, 12]],
            'top5' => ['top5', []],
            'top5RankHistory' => ['top5RankHistory', [CarbonImmutable::parse('2026-01-10 11:30:00')]],
            'name' => ['name', [10]],
        ];
    }
}
