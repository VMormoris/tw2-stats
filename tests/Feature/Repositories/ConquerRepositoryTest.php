<?php

namespace Tests\Feature\Repositories;

use App\Models\Conquer;
use App\Models\Player;
use App\Models\Tribe;
use App\Models\Village;
use App\Models\World;
use App\Repositories\ConquerRepository;
use Closure;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Every world starts with tribe 0 (Not in tribe) and player 0 (Barbarians).
 */
class ConquerRepositoryTest extends RepositoryTestCase
{
    private ConquerRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new ConquerRepository();
    }

    /**
     * @param Closure(ConquerRepository, string $filter, int $page, int $items): LengthAwarePaginator $list A list of conquers
     * @param array $days The days of the list's conquers, from conquers()
     */
    #[DataProvider('lists')]
    public function test_list_returns_the_conquers_newest_first(Closure $list, array $days, array $without): void
    {
        $this->conquers(self::WORLD);

        $this->assertSame($days, $this->days($list($this->repository, '', 1, 12)));
    }

    /**
     * @param Closure(ConquerRepository, string $filter, int $page, int $items): LengthAwarePaginator $list A list of conquers
     * @param array $days The days of the list's conquers, from conquers()
     * @param array $without Columns the list leaves out, as they hold the player or tribe of the list
     */
    #[DataProvider('lists')]
    public function test_list_joins_the_names(Closure $list, array $days, array $without): void
    {
        $this->conquers(self::WORLD);

        $first = $list($this->repository, '', 1, 12)->items()[0]->toArray();

        $this->assertSame(array_diff_key(self::row($days[0]), array_flip($without)), $first);
    }

    /**
     * @param Closure(ConquerRepository, string $filter, int $page, int $items): LengthAwarePaginator $list A list of conquers
     * @param array $days The days of the list's conquers, from conquers()
     */
    #[DataProvider('lists')]
    public function test_list_pages(Closure $list, array $days, array $without): void
    {
        $this->conquers(self::WORLD);

        $this->assertPages(fn (int $page, int $items) => $list($this->repository, '', $page, $items), count($days));
    }

    public static function lists(): array
    {
        return [
            'ofWorld' => [
                'list' => fn (ConquerRepository $repository, string $filter, int $page, int $items) => $repository->ofWorld(self::WORLD, $filter, $page, $items),
                'days' => [7, 6, 5, 4, 3, 2, 1],
                'without' => [],
            ],
            'ofPlayer' => [
                'list' => fn (ConquerRepository $repository, string $filter, int $page, int $items) => $repository->ofPlayer(self::WORLD, 10, $filter, $page, $items),
                'days' => [7, 5, 4, 3, 2, 1],
                'without' => [],
            ],
            'lossesOfPlayer' => [
                'list' => fn (ConquerRepository $repository, string $filter, int $page, int $items) => $repository->lossesOfPlayer(self::WORLD, 10, $filter, $page, $items),
                'days' => [7, 3],
                'without' => ['old owner'],
            ],
            'gainsOfPlayer' => [
                'list' => fn (ConquerRepository $repository, string $filter, int $page, int $items) => $repository->gainsOfPlayer(self::WORLD, 10, $filter, $page, $items),
                'days' => [5, 4, 2, 1],
                'without' => ['new owner'],
            ],
            'ofTribe' => [
                'list' => fn (ConquerRepository $repository, string $filter, int $page, int $items) => $repository->ofTribe(self::WORLD, 1, $filter, $page, $items),
                'days' => [7, 6, 5, 4, 3, 2, 1],
                'without' => [],
            ],
            'lossesOfTribe' => [
                'list' => fn (ConquerRepository $repository, string $filter, int $page, int $items) => $repository->lossesOfTribe(self::WORLD, 1, $filter, $page, $items),
                'days' => [7, 6, 4, 3],
                'without' => ['old tribe'],
            ],
            'gainsOfTribe' => [
                'list' => fn (ConquerRepository $repository, string $filter, int $page, int $items) => $repository->gainsOfTribe(self::WORLD, 1, $filter, $page, $items),
                'days' => [5, 4, 2, 1],
                'without' => ['new tribe'],
            ],
            'internalsOfTribe' => [
                'list' => fn (ConquerRepository $repository, string $filter, int $page, int $items) => $repository->internalsOfTribe(self::WORLD, 1, $filter, $page, $items),
                'days' => [4],
                'without' => ['old tribe', 'new tribe'],
            ],
        ];
    }

    /**
     * @param Closure(ConquerRepository, string $filter, int $page, int $items): LengthAwarePaginator $list A list of conquers
     * @param array $days The days of the matching conquers, from conquers()
     */
    #[DataProvider('filters')]
    public function test_list_filters_on_the_lowercase_names(Closure $list, string $filter, array $days): void
    {
        $this->conquers(self::WORLD);

        $this->assertSame($days, $this->days($list($this->repository, $filter, 1, 12)));
    }

    public static function filters(): array
    {
        $lists = self::lists();

        return [
            'ofWorld, village' => [$lists['ofWorld']['list'], 'camp', [3]],
            'ofWorld, _ matches literally' => [$lists['ofWorld']['list'], 'fort_one', [7, 1]],
            'ofWorld, % matches literally' => [$lists['ofWorld']['list'], '%', []],
            'ofWorld, \\ matches literally' => [$lists['ofWorld']['list'], 'fort\\_one', []],
            // The service lowercases the filter, the repository takes it as it is
            'ofWorld, case' => [$lists['ofWorld']['list'], 'Camp', []],
            'ofWorld, players' => [$lists['ofWorld']['list'], 'bob', [6, 4]],
            'ofWorld, tribes' => [$lists['ofWorld']['list'], 'beta', [7, 6, 5, 3, 2]],
            'ofWorld, none' => [$lists['ofWorld']['list'], 'zzz', []],
            'ofPlayer, players' => [$lists['ofPlayer']['list'], 'cid', [7, 5, 3, 2]],
            'ofPlayer, not tribes' => [$lists['ofPlayer']['list'], 'beta', []],
            'lossesOfPlayer, new owner' => [$lists['lossesOfPlayer']['list'], 'cid', [7, 3]],
            'lossesOfPlayer, not old owner' => [$lists['lossesOfPlayer']['list'], 'ann', []],
            'gainsOfPlayer, old owner' => [$lists['gainsOfPlayer']['list'], 'bob', [4]],
            'gainsOfPlayer, not new owner' => [$lists['gainsOfPlayer']['list'], 'ann', []],
            'ofTribe, tribes' => [$lists['ofTribe']['list'], 'beta', [7, 6, 5, 3, 2]],
            'lossesOfTribe, new tribe' => [$lists['lossesOfTribe']['list'], 'beta', [7, 6, 3]],
            'lossesOfTribe, players' => [$lists['lossesOfTribe']['list'], 'bob', [6, 4]],
            'gainsOfTribe, old tribe' => [$lists['gainsOfTribe']['list'], 'beta', [5, 2]],
            'gainsOfTribe, village' => [$lists['gainsOfTribe']['list'], 'keep', [4]],
            'internalsOfTribe, players' => [$lists['internalsOfTribe']['list'], 'bob', [4]],
            'internalsOfTribe, not tribes' => [$lists['internalsOfTribe']['list'], 'alpha', []],
        ];
    }

    public function test_lists_order_conquers_at_the_same_time_by_insertion(): void
    {
        $this->conquers(self::WORLD);
        // Cid also takes 101 from Ann on the 7th, after Fort_One
        Conquer::factory(['wid' => self::WORLD, 'vid' => 101, 'name' => 'Later', 'prevpid' => 10, 'prevtid' => 1, 'nextpid' => 20, 'nexttid' => 2, 'timestamp' => '2026-01-07 12:00:00'])->create();

        $names = array_column($this->rows($this->repository->ofWorld(self::WORLD, '', 1, 2), ['name']), 'name');
        $this->assertSame(['Fort_One', 'Later'], $names);
    }

    public function test_of_village_lists_the_takeovers(): void
    {
        $this->conquers(self::WORLD);

        $this->assertSame([7, 1], $this->days($this->repository->ofVillage(self::WORLD, 100, 1, 12)));
        $this->assertSame(array_diff_key(self::row(7), ['vid' => true, 'vname' => true]), $this->repository->ofVillage(self::WORLD, 100, 1, 12)->items()[0]->toArray());
        $this->assertSame([6], $this->days($this->repository->ofVillage(self::WORLD, 105, 1, 12)));
        $this->assertSame([5], $this->days($this->repository->ofVillage(self::WORLD, 104, 1, 12)));
    }

    public function test_of_village_pages(): void
    {
        $this->conquers(self::WORLD);

        $page = $this->repository->ofVillage(self::WORLD, 100, 2, 1);
        $this->assertSame(2, $page->total());
        $this->assertSame([1], $this->days($page));
        $this->assertSame([], $this->days($this->repository->ofVillage(self::WORLD, 100, 3, 1)));
    }

    public function test_counts_the_conquers_of_a_player_or_tribe(): void
    {
        $this->conquers(self::WORLD);

        // Ann loses 102 and 100, gains 100, 101, 103 and 104; Bob loses 103 and 105
        $this->assertSame([2, 4, 2, 0], [
            $this->repository->countLostByPlayer(self::WORLD, 10),
            $this->repository->countGainedByPlayer(self::WORLD, 10),
            $this->repository->countLostByPlayer(self::WORLD, 11),
            $this->repository->countGainedByPlayer(self::WORLD, 11),
        ]);
        // Losses and gains of Alpha count the internal conquer of 103
        $this->assertSame([4, 4, 1, 2, 3], [
            $this->repository->countLostByTribe(self::WORLD, 1),
            $this->repository->countGainedByTribe(self::WORLD, 1),
            $this->repository->countInternalOfTribe(self::WORLD, 1),
            $this->repository->countLostByTribe(self::WORLD, 2),
            $this->repository->countGainedByTribe(self::WORLD, 2),
        ]);
    }

    public function test_count_takeovers_of_village(): void
    {
        $this->conquers(self::WORLD);

        $this->assertSame([2, 1, 1], [
            $this->repository->countTakeoversOfVillage(self::WORLD, 100),
            $this->repository->countTakeoversOfVillage(self::WORLD, 104),
            $this->repository->countTakeoversOfVillage(self::WORLD, 105),
        ]);
    }

    public function test_latest5_lists_the_newest_conquers_with_the_village_name(): void
    {
        $this->conquers(self::WORLD);

        $latest = $this->repository->latest5(self::WORLD);

        $this->assertSame(['2026-01-07 12:00:00', '2026-01-06 12:00:00', '2026-01-05 12:00:00', '2026-01-04 12:00:00', '2026-01-03 12:00:00'], $latest->pluck('timestamp')->all());
        // The village's name now, not the name it had when taken (Ruin)
        $this->assertSame([
            'vid' => 105, 'vname' => 'V105', 'x' => 505, 'y' => 605,
            'prevpid' => 11, 'old owner' => 'Bob', 'nextpid' => 20, 'new owner' => 'Cid',
            'prevtid' => 1, 'old tribe' => 'Alpha', 'nexttid' => 2, 'new tribe' => 'Beta',
            'timestamp' => '2026-01-06 12:00:00',
        ], $latest[1]->toArray());
    }

    /**
     * @param Closure(ConquerRepository, int $id): mixed $stats The stats of player or tribe $id
     * @param bool $gains Whether the stats count gains, else losses
     * @param string $prefix Name prefix of the counterparts, P for players and T for tribes
     * @param string $value Name of the count column
     */
    #[DataProvider('stats')]
    public function test_stats_rank_up_to_6_counterparts(Closure $stats, bool $gains, string $prefix, string $value): void
    {
        $this->rivals($gains, 6);

        $this->assertSame(
            array_map(fn ($k) => ['num' => $k, 'id' => 50 + $k, 'name' => $prefix . (50 + $k), $value => 8 - $k], range(1, 6)),
            $this->arrays($stats($this->repository, 50))
        );
    }

    /**
     * @param Closure(ConquerRepository, int $id): mixed $stats The stats of player or tribe $id
     * @param bool $gains Whether the stats count gains, else losses
     * @param string $prefix Name prefix of the counterparts, P for players and T for tribes
     * @param string $value Name of the count column
     */
    #[DataProvider('stats')]
    public function test_stats_sum_the_counterparts_after_the_6th_as_other(Closure $stats, bool $gains, string $prefix, string $value): void
    {
        $this->rivals($gains, 7);

        $this->assertSame(
            array_merge(
                array_map(fn ($k) => ['num' => $k, 'id' => 50 + $k, 'name' => $prefix . (50 + $k), $value => 8 - $k], range(1, 6)),
                [['num' => 7, 'id' => 0, 'name' => 'Other', $value => 1]]
            ),
            $this->arrays($stats($this->repository, 50))
        );
    }

    public function test_barbarians_are_counted_apart_from_the_stats(): void
    {
        $this->rivals(true, 1);
        Conquer::factory()->count(9)->create(['wid' => self::WORLD, 'prevpid' => 0, 'prevtid' => 0, 'nextpid' => 50, 'nexttid' => 50]);

        $this->assertSame(9, $this->repository->countBarbariansGainedByPlayer(self::WORLD, 50));
        $this->assertSame(9, $this->repository->countBarbariansGainedByTribe(self::WORLD, 50));
        $this->assertSame([51], $this->repository->tribeVsTribeGains(self::WORLD, 50)->pluck('id')->all());
        $this->assertSame([51], $this->repository->tribeVsPlayerGains(self::WORLD, 50)->pluck('id')->all());
    }

    public function test_the_barbarians_own_losses_are_in_the_stats(): void
    {
        $this->rivals(true, 1);
        Conquer::factory()->count(9)->create(['wid' => self::WORLD, 'prevpid' => 0, 'prevtid' => 0, 'nextpid' => 51, 'nexttid' => 51]);

        foreach (['playerVsTribeLosses', 'playerVsPlayerLosses', 'tribeVsTribeLosses', 'tribeVsPlayerLosses'] as $stats) {
            $this->assertSame([[51, 9]], $this->repository->$stats(self::WORLD, 0)->map(fn ($row) => [$row->id, $row->losses])->all(), $stats);
        }
    }

    public function test_stats_without_conquers_are_empty(): void
    {
        foreach (self::stats() as $name => [$stats]) {
            $this->assertSame([], $stats($this->repository, 99)->all(), $name);
        }
    }

    public static function stats(): array
    {
        return [
            'playerVsTribeGains' => [fn (ConquerRepository $repository, int $id) => $repository->playerVsTribeGains(self::WORLD, $id), true, 'T', 'gains'],
            'playerVsTribeLosses' => [fn (ConquerRepository $repository, int $id) => $repository->playerVsTribeLosses(self::WORLD, $id), false, 'T', 'losses'],
            'playerVsPlayerGains' => [fn (ConquerRepository $repository, int $id) => $repository->playerVsPlayerGains(self::WORLD, $id), true, 'P', 'gains'],
            'playerVsPlayerLosses' => [fn (ConquerRepository $repository, int $id) => $repository->playerVsPlayerLosses(self::WORLD, $id), false, 'P', 'losses'],
            'tribeVsTribeGains' => [fn (ConquerRepository $repository, int $id) => $repository->tribeVsTribeGains(self::WORLD, $id), true, 'T', 'gains'],
            'tribeVsTribeLosses' => [fn (ConquerRepository $repository, int $id) => $repository->tribeVsTribeLosses(self::WORLD, $id), false, 'T', 'losses'],
            'tribeVsPlayerGains' => [fn (ConquerRepository $repository, int $id) => $repository->tribeVsPlayerGains(self::WORLD, $id), true, 'P', 'gains'],
            'tribeVsPlayerLosses' => [fn (ConquerRepository $repository, int $id) => $repository->tribeVsPlayerLosses(self::WORLD, $id), false, 'P', 'losses'],
        ];
    }

    /**
     * @param Closure(ConquerRepository): mixed $query A query on world zz1
     */
    #[DataProvider('queries')]
    public function test_ignores_other_worlds(Closure $query): void
    {
        $this->conquers(self::WORLD);
        $expected = $query($this->repository);

        // The same ids in zz0, with other names and coordinates. Its partitions come
        // before zz1's, so a query without the world filter finds its rows first.
        World::factory()->create(['wid' => 'zz0']);
        $this->conquers('zz0');
        Village::where('wid', 'zz0')->update(['x' => 1, 'y' => 2]);
        Player::where('wid', 'zz0')->update(['name' => DB::raw("name || ' 2'"), 'nname' => DB::raw("nname || ' 2'")]);
        Tribe::where('wid', 'zz0')->update(['name' => DB::raw("name || ' 2'"), 'nname' => DB::raw("nname || ' 2'")]);

        $this->assertEquals($expected, $query($this->repository));
    }

    public static function queries(): array
    {
        // The stats subjects' counterparts have distinct counts, so the order is fixed
        return [
            'ofWorld' => [fn (ConquerRepository $repository) => $repository->ofWorld(self::WORLD, '', 1, 12)],
            'ofPlayer' => [fn (ConquerRepository $repository) => $repository->ofPlayer(self::WORLD, 10, '', 1, 12)],
            'lossesOfPlayer' => [fn (ConquerRepository $repository) => $repository->lossesOfPlayer(self::WORLD, 10, '', 1, 12)],
            'gainsOfPlayer' => [fn (ConquerRepository $repository) => $repository->gainsOfPlayer(self::WORLD, 10, '', 1, 12)],
            'ofTribe' => [fn (ConquerRepository $repository) => $repository->ofTribe(self::WORLD, 1, '', 1, 12)],
            'lossesOfTribe' => [fn (ConquerRepository $repository) => $repository->lossesOfTribe(self::WORLD, 1, '', 1, 12)],
            'gainsOfTribe' => [fn (ConquerRepository $repository) => $repository->gainsOfTribe(self::WORLD, 1, '', 1, 12)],
            'internalsOfTribe' => [fn (ConquerRepository $repository) => $repository->internalsOfTribe(self::WORLD, 1, '', 1, 12)],
            'ofVillage' => [fn (ConquerRepository $repository) => $repository->ofVillage(self::WORLD, 100, 1, 12)],
            'countLostByPlayer' => [fn (ConquerRepository $repository) => $repository->countLostByPlayer(self::WORLD, 10)],
            'countGainedByPlayer' => [fn (ConquerRepository $repository) => $repository->countGainedByPlayer(self::WORLD, 10)],
            'countLostByTribe' => [fn (ConquerRepository $repository) => $repository->countLostByTribe(self::WORLD, 1)],
            'countBarbariansGainedByPlayer' => [fn (ConquerRepository $repository) => $repository->countBarbariansGainedByPlayer(self::WORLD, 10)],
            'countBarbariansGainedByTribe' => [fn (ConquerRepository $repository) => $repository->countBarbariansGainedByTribe(self::WORLD, 1)],
            'countGainedByTribe' => [fn (ConquerRepository $repository) => $repository->countGainedByTribe(self::WORLD, 1)],
            'countInternalOfTribe' => [fn (ConquerRepository $repository) => $repository->countInternalOfTribe(self::WORLD, 1)],
            'countTakeoversOfVillage' => [fn (ConquerRepository $repository) => $repository->countTakeoversOfVillage(self::WORLD, 100)],
            'latest5' => [fn (ConquerRepository $repository) => $repository->latest5(self::WORLD)],
            'playerVsTribeGains' => [fn (ConquerRepository $repository) => $repository->playerVsTribeGains(self::WORLD, 20)],
            'playerVsTribeLosses' => [fn (ConquerRepository $repository) => $repository->playerVsTribeLosses(self::WORLD, 20)],
            'playerVsPlayerGains' => [fn (ConquerRepository $repository) => $repository->playerVsPlayerGains(self::WORLD, 20)],
            'playerVsPlayerLosses' => [fn (ConquerRepository $repository) => $repository->playerVsPlayerLosses(self::WORLD, 20)],
            'tribeVsTribeGains' => [fn (ConquerRepository $repository) => $repository->tribeVsTribeGains(self::WORLD, 2)],
            'tribeVsTribeLosses' => [fn (ConquerRepository $repository) => $repository->tribeVsTribeLosses(self::WORLD, 2)],
            'tribeVsPlayerGains' => [fn (ConquerRepository $repository) => $repository->tribeVsPlayerGains(self::WORLD, 2)],
            'tribeVsPlayerLosses' => [fn (ConquerRepository $repository) => $repository->tribeVsPlayerLosses(self::WORLD, 2)],
        ];
    }

    /**
     * Ann (10) and Bob (11) are in Alpha (1), Cid (20) in Beta (2). One conquer a
     * day, from the 1st to the 7th:
     *  1. Ann takes Fort_One (100) from the Barbarians
     *  2. Ann takes Fortxone (101) from Cid
     *  3. Cid takes Camp (102) from Ann
     *  4. Ann takes Keep (103) from Bob, inside Alpha
     *  5. Ann takes Tower (104) from Cid
     *  6. Cid takes Ruin (105) from Bob
     *  7. Cid takes Fort_One (100) from Ann
     * The villages are now named V100 to V105; the conquers keep the names of then.
     * @param string $world Name of the world
     */
    private function conquers(string $world): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 1, 'name' => 'Alpha']);
        Tribe::factory()->create(['wid' => $world, 'id' => 2, 'name' => 'Beta']);
        Player::factory()->create(['wid' => $world, 'id' => 10, 'name' => 'Ann', 'tid' => 1]);
        Player::factory()->create(['wid' => $world, 'id' => 11, 'name' => 'Bob', 'tid' => 1]);
        Player::factory()->create(['wid' => $world, 'id' => 20, 'name' => 'Cid', 'tid' => 2]);

        Village::factory(['wid' => $world, 'id' => 100, 'name' => 'V100', 'x' => 500, 'y' => 600, 'pid' => 20, 'tid' => 2])
            ->withConquers(
                Conquer::factory(['name' => 'Fort_One', 'prevpid' => 0, 'prevtid' => 0, 'nextpid' => 10, 'nexttid' => 1, 'points' => 100, 'timestamp' => '2026-01-01 12:00:00']),
                Conquer::factory(['name' => 'Fort_One', 'prevpid' => 10, 'prevtid' => 1, 'nextpid' => 20, 'nexttid' => 2, 'points' => 700, 'timestamp' => '2026-01-07 12:00:00']),
            )
            ->create();
        Village::factory(['wid' => $world, 'id' => 101, 'name' => 'V101', 'x' => 501, 'y' => 601, 'pid' => 10, 'tid' => 1])
            ->withConquers(
                Conquer::factory(['name' => 'Fortxone', 'prevpid' => 20, 'prevtid' => 2, 'nextpid' => 10, 'nexttid' => 1, 'points' => 200, 'timestamp' => '2026-01-02 12:00:00']),
            )
            ->create();
        Village::factory(['wid' => $world, 'id' => 102, 'name' => 'V102', 'x' => 502, 'y' => 602, 'pid' => 20, 'tid' => 2])
            ->withConquers(
                Conquer::factory(['name' => 'Camp', 'prevpid' => 10, 'prevtid' => 1, 'nextpid' => 20, 'nexttid' => 2, 'points' => 300, 'timestamp' => '2026-01-03 12:00:00']),
            )
            ->create();
        Village::factory(['wid' => $world, 'id' => 103, 'name' => 'V103', 'x' => 503, 'y' => 603, 'pid' => 10, 'tid' => 1])
            ->withConquers(
                Conquer::factory(['name' => 'Keep', 'prevpid' => 11, 'prevtid' => 1, 'nextpid' => 10, 'nexttid' => 1, 'points' => 400, 'timestamp' => '2026-01-04 12:00:00']),
            )
            ->create();
        Village::factory(['wid' => $world, 'id' => 104, 'name' => 'V104', 'x' => 504, 'y' => 604, 'pid' => 10, 'tid' => 1])
            ->withConquers(
                Conquer::factory(['name' => 'Tower', 'prevpid' => 20, 'prevtid' => 2, 'nextpid' => 10, 'nexttid' => 1, 'points' => 500, 'timestamp' => '2026-01-05 12:00:00']),
            )
            ->create();
        Village::factory(['wid' => $world, 'id' => 105, 'name' => 'V105', 'x' => 505, 'y' => 605, 'pid' => 20, 'tid' => 2])
            ->withConquers(
                Conquer::factory(['name' => 'Ruin', 'prevpid' => 11, 'prevtid' => 1, 'nextpid' => 20, 'nexttid' => 2, 'points' => 600, 'timestamp' => '2026-01-06 12:00:00']),
            )
            ->create();
    }

    /**
     * @param int $day 4, 5 or 7
     * @return array Every column a list can return for the conquer of the day in conquers()
     */
    private static function row(int $day): array
    {
        return [
            4 => ['vid' => 103, 'name' => 'Keep', 'vname' => 'V103', 'x' => 503, 'y' => 603, 'prevpid' => 11, 'old owner' => 'Bob', 'nextpid' => 10, 'new owner' => 'Ann',
                'prevtid' => 1, 'old tribe' => 'Alpha', 'nexttid' => 1, 'new tribe' => 'Alpha', 'points' => 400, 'timestamp' => '2026-01-04 12:00:00'],
            5 => ['vid' => 104, 'name' => 'Tower', 'vname' => 'V104', 'x' => 504, 'y' => 604, 'prevpid' => 20, 'old owner' => 'Cid', 'nextpid' => 10, 'new owner' => 'Ann',
                'prevtid' => 2, 'old tribe' => 'Beta', 'nexttid' => 1, 'new tribe' => 'Alpha', 'points' => 500, 'timestamp' => '2026-01-05 12:00:00'],
            7 => ['vid' => 100, 'name' => 'Fort_One', 'vname' => 'V100', 'x' => 500, 'y' => 600, 'prevpid' => 10, 'old owner' => 'Ann', 'nextpid' => 20, 'new owner' => 'Cid',
                'prevtid' => 1, 'old tribe' => 'Alpha', 'nexttid' => 2, 'new tribe' => 'Beta', 'points' => 700, 'timestamp' => '2026-01-07 12:00:00'],
        ][$day];
    }

    /**
     * @param LengthAwarePaginator $page A page of conquers
     * @return array The day of each conquer, its number in conquers()
     */
    private function days(LengthAwarePaginator $page): array
    {
        return array_map(fn ($row) => (int) substr($row['timestamp'], 8, 2), $this->rows($page, ['timestamp']));
    }

    /**
     * Player 50 of tribe 50 and its rivals: player 50 + k of tribe 50 + k, for k from 1
     * to $rivals, takes 8 - k villages from 50 (or loses them to 50, for gains)
     * @param bool $gains Whether 50 takes the villages, else loses them
     * @param int $rivals Number of rivals, up to 7
     */
    private function rivals(bool $gains, int $rivals): void
    {
        foreach (range(50, 50 + $rivals) as $id) {
            Tribe::factory()->create(['wid' => self::WORLD, 'id' => $id, 'name' => "T$id"]);
            Player::factory()->create(['wid' => self::WORLD, 'id' => $id, 'name' => "P$id", 'tid' => $id]);
        }
        foreach (range(1, $rivals) as $k) {
            [$from, $to] = $gains ? [50 + $k, 50] : [50, 50 + $k];
            foreach (range(1, 8 - $k) as $i) {
                Conquer::factory()->create(['wid' => self::WORLD, 'prevpid' => $from, 'prevtid' => $from, 'nextpid' => $to, 'nexttid' => $to]);
            }
        }
    }
}
