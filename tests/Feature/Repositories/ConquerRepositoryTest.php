<?php

namespace Tests\Feature\Repositories;

use App\Models\Conquer;
use App\Models\Player;
use App\Models\Tribe;
use App\Models\Village;
use App\Models\World;
use App\Repositories\ConquerRepository;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\DataProvider;

class ConquerRepositoryTest extends RepositoryTestCase
{
    private ConquerRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new ConquerRepository();
        $this->fixture(self::WORLD, '');
    }

    /**
     * Ann (10) and Bob (11) are in Alpha (1), Cid (20) in Beta (2). One conquer a
     * day, from the 1st to the 7th:
     *  1. Ann takes village 100 from the Barbarians
     *  2. Ann takes 101 from Cid
     *  3. Cid takes 102 from Ann
     *  4. Ann takes 103 from Bob, inside Alpha
     *  5. Ann takes 104 from Cid
     *  6. Cid takes 105 from Bob
     *  7. Cid takes 100 from Ann
     * @param string $world Name of the world
     * @param string $suffix Added to every name
     */
    private function fixture(string $world, string $suffix): void
    {
        Tribe::factory()->create(['wid' => $world, 'id' => 1, 'name' => "Alpha$suffix"]);
        Tribe::factory()->create(['wid' => $world, 'id' => 2, 'name' => "Beta$suffix"]);
        Player::factory()->create(['wid' => $world, 'id' => 10, 'name' => "Ann$suffix", 'tid' => 1]);
        Player::factory()->create(['wid' => $world, 'id' => 11, 'name' => "Bob$suffix", 'tid' => 1]);
        Player::factory()->create(['wid' => $world, 'id' => 20, 'name' => "Cid$suffix", 'tid' => 2]);
        foreach (range(100, 105) as $id) {
            Village::factory()->create(['wid' => $world, 'id' => $id, 'name' => "V$id$suffix", 'x' => $id + 400, 'y' => $id + 500]);
        }

        $conquers = [
            [100, 'Fort_One', 0, 10, 0, 1],
            [101, 'Fortxone', 20, 10, 2, 1],
            [102, 'Camp', 10, 20, 1, 2],
            [103, 'Keep', 11, 10, 1, 1],
            [104, 'Tower', 20, 10, 2, 1],
            [105, 'Ruin', 11, 20, 1, 2],
            [100, 'Fort_One', 10, 20, 1, 2],
        ];
        foreach ($conquers as $i => [$vid, $name, $prevpid, $nextpid, $prevtid, $nexttid]) {
            $day = $i + 1;
            Conquer::factory()->create([
                'wid' => $world, 'vid' => $vid, 'name' => "$name$suffix",
                'prevpid' => $prevpid, 'nextpid' => $nextpid, 'prevtid' => $prevtid, 'nexttid' => $nexttid,
                'points' => $day * 100, 'timestamp' => "2026-01-0$day 12:00:00",
            ]);
        }
    }

    /**
     * @param LengthAwarePaginator $page A page of conquers
     * @return array The day of each conquer, which is its number in the fixture
     */
    private function days(LengthAwarePaginator $page): array
    {
        return array_map(fn ($row) => (int) substr($row['timestamp'], 8, 2), $this->rows($page, ['timestamp']));
    }

    #[DataProvider('lists')]
    public function test_list_returns_the_conquers_newest_first(string $method, array $args, array $days): void
    {
        $this->assertSame($days, $this->days($this->repository->$method(self::WORLD, ...$args, ...['', 1, 12])));
    }

    public static function lists(): array
    {
        return [
            'ofWorld' => ['ofWorld', [], [7, 6, 5, 4, 3, 2, 1]],
            'ofPlayer' => ['ofPlayer', [10], [7, 5, 4, 3, 2, 1]],
            'lossesOfPlayer' => ['lossesOfPlayer', [10], [7, 3]],
            'gainsOfPlayer' => ['gainsOfPlayer', [10], [5, 4, 2, 1]],
            'ofTribe' => ['ofTribe', [1], [7, 6, 5, 4, 3, 2, 1]],
            'lossesOfTribe' => ['lossesOfTribe', [1], [7, 6, 4, 3]],
            'gainsOfTribe' => ['gainsOfTribe', [1], [5, 4, 2, 1]],
            'internalsOfTribe' => ['internalsOfTribe', [1], [4]],
        ];
    }

    public function test_of_village_lists_the_takeovers(): void
    {
        $this->assertSame([7, 1], $this->days($this->repository->ofVillage(self::WORLD, 100, 1, 12)));
        $this->assertSame([6], $this->days($this->repository->ofVillage(self::WORLD, 105, 1, 12)));
        $this->assertSame([5], $this->days($this->repository->ofVillage(self::WORLD, 104, 1, 12)));
    }

    public function test_lists_order_conquers_at_the_same_time_by_insertion(): void
    {
        Conquer::factory()->create(['vid' => 101, 'name' => 'Later', 'prevpid' => 10, 'nextpid' => 20, 'prevtid' => 1, 'nexttid' => 2, 'timestamp' => '2026-01-07 12:00:00']);

        $names = array_column($this->rows($this->repository->ofWorld(self::WORLD, '', 1, 2), ['name']), 'name');
        $this->assertSame(['Fort_One', 'Later'], $names);
    }

    #[DataProvider('firstRows')]
    public function test_list_joins_the_names(string $method, array $args, int $day, array $without): void
    {
        $first = $this->repository->$method(self::WORLD, ...$args)->items()[0]->toArray();

        $this->assertSame(array_diff_key(self::row($day), array_flip($without)), $first);
    }

    /**
     * @param int $day 4, 5 or 7
     * @return array Every column a list can return for the conquer of the day
     */
    private static function row(int $day): array
    {
        return [
            4 => ['vid' => 103, 'name' => 'Keep', 'x' => 503, 'y' => 603, 'prevpid' => 11, 'old owner' => 'Bob', 'nextpid' => 10, 'new owner' => 'Ann',
                'prevtid' => 1, 'old tribe' => 'Alpha', 'nexttid' => 1, 'new tribe' => 'Alpha', 'points' => 400, 'timestamp' => '2026-01-04 12:00:00'],
            5 => ['vid' => 104, 'name' => 'Tower', 'x' => 504, 'y' => 604, 'prevpid' => 20, 'old owner' => 'Cid', 'nextpid' => 10, 'new owner' => 'Ann',
                'prevtid' => 2, 'old tribe' => 'Beta', 'nexttid' => 1, 'new tribe' => 'Alpha', 'points' => 500, 'timestamp' => '2026-01-05 12:00:00'],
            7 => ['vid' => 100, 'name' => 'Fort_One', 'x' => 500, 'y' => 600, 'prevpid' => 10, 'old owner' => 'Ann', 'nextpid' => 20, 'new owner' => 'Cid',
                'prevtid' => 1, 'old tribe' => 'Alpha', 'nexttid' => 2, 'new tribe' => 'Beta', 'points' => 700, 'timestamp' => '2026-01-07 12:00:00'],
        ][$day];
    }

    public static function firstRows(): array
    {
        return [
            'ofWorld' => ['ofWorld', ['', 1, 12], 7, []],
            'ofPlayer' => ['ofPlayer', [10, '', 1, 12], 7, []],
            'lossesOfPlayer' => ['lossesOfPlayer', [10, '', 1, 12], 7, ['old owner']],
            'gainsOfPlayer' => ['gainsOfPlayer', [10, '', 1, 12], 5, ['new owner']],
            'ofTribe' => ['ofTribe', [1, '', 1, 12], 7, []],
            'lossesOfTribe' => ['lossesOfTribe', [1, '', 1, 12], 7, ['old tribe']],
            'gainsOfTribe' => ['gainsOfTribe', [1, '', 1, 12], 5, ['new tribe']],
            'internalsOfTribe' => ['internalsOfTribe', [1, '', 1, 12], 4, ['old tribe', 'new tribe']],
            'ofVillage' => ['ofVillage', [100, 1, 12], 7, ['vid']],
        ];
    }

    #[DataProvider('pages')]
    public function test_list_pages(string $method, array $args, int $total): void
    {
        $this->assertPages(fn ($page, $items) => $this->repository->$method(self::WORLD, ...$args, ...['', $page, $items]), $total);
    }

    public static function pages(): array
    {
        return [
            'ofWorld' => ['ofWorld', [], 7],
            'ofPlayer' => ['ofPlayer', [10], 6],
            'gainsOfPlayer' => ['gainsOfPlayer', [10], 4],
            'ofTribe' => ['ofTribe', [1], 7],
            'lossesOfTribe' => ['lossesOfTribe', [1], 4],
            'gainsOfTribe' => ['gainsOfTribe', [1], 4],
        ];
    }

    public function test_of_village_pages(): void
    {
        $page = $this->repository->ofVillage(self::WORLD, 100, 2, 1);
        $this->assertSame(2, $page->total());
        $this->assertSame([1], $this->days($page));
        $this->assertSame([], $this->days($this->repository->ofVillage(self::WORLD, 100, 3, 1)));
    }

    #[DataProvider('filters')]
    public function test_list_filters_on_the_names_ignoring_case(string $method, array $args, string $filter, array $days): void
    {
        $this->assertSame($days, $this->days($this->repository->$method(self::WORLD, ...$args, ...[$filter, 1, 12])));
    }

    public static function filters(): array
    {
        return [
            'ofWorld, village' => ['ofWorld', [], 'camp', [3]],
            'ofWorld, _ matches literally' => ['ofWorld', [], 'fort_one', [7, 1]],
            'ofWorld, % matches literally' => ['ofWorld', [], '%', []],
            'ofWorld, \\ matches literally' => ['ofWorld', [], 'fort\\_one', []],
            'ofWorld, case' => ['ofWorld', [], 'CAMP', [3]],
            'ofWorld, players' => ['ofWorld', [], 'bob', [6, 4]],
            'ofWorld, tribes' => ['ofWorld', [], 'beta', [7, 6, 5, 3, 2]],
            'ofWorld, none' => ['ofWorld', [], 'zzz', []],
            'ofPlayer, players' => ['ofPlayer', [10], 'cid', [7, 5, 3, 2]],
            'ofPlayer, not tribes' => ['ofPlayer', [10], 'beta', []],
            'lossesOfPlayer, new owner' => ['lossesOfPlayer', [10], 'cid', [7, 3]],
            'lossesOfPlayer, not old owner' => ['lossesOfPlayer', [10], 'ann', []],
            'gainsOfPlayer, old owner' => ['gainsOfPlayer', [10], 'bob', [4]],
            'gainsOfPlayer, not new owner' => ['gainsOfPlayer', [10], 'ann', []],
            'ofTribe, tribes' => ['ofTribe', [1], 'beta', [7, 6, 5, 3, 2]],
            'lossesOfTribe, new tribe' => ['lossesOfTribe', [1], 'beta', [7, 6, 3]],
            'lossesOfTribe, players' => ['lossesOfTribe', [1], 'bob', [6, 4]],
            'gainsOfTribe, old tribe' => ['gainsOfTribe', [1], 'beta', [5, 2]],
            'gainsOfTribe, village' => ['gainsOfTribe', [1], 'keep', [4]],
            'internalsOfTribe, players' => ['internalsOfTribe', [1], 'bob', [4]],
            'internalsOfTribe, not tribes' => ['internalsOfTribe', [1], 'alpha', []],
        ];
    }

    public function test_counts_the_conquers_of_a_player_or_tribe(): void
    {
        $this->assertSame([2, 4, 2, 0], [
            $this->repository->countLostByPlayer(self::WORLD, 10),
            $this->repository->countGainedByPlayer(self::WORLD, 10),
            $this->repository->countLostByPlayer(self::WORLD, 11),
            $this->repository->countGainedByPlayer(self::WORLD, 11),
        ]);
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
        $this->assertSame([2, 1, 1], [
            $this->repository->countTakeoversOfVillage(self::WORLD, 100),
            $this->repository->countTakeoversOfVillage(self::WORLD, 104),
            $this->repository->countTakeoversOfVillage(self::WORLD, 105),
        ]);
    }

    public function test_latest5_lists_the_newest_conquers_with_the_village_name(): void
    {
        $latest = $this->repository->latest5(self::WORLD);

        $this->assertSame(['2026-01-07 12:00:00', '2026-01-06 12:00:00', '2026-01-05 12:00:00', '2026-01-04 12:00:00', '2026-01-03 12:00:00'], $latest->pluck('timestamp')->all());
        $this->assertSame([
            'vid' => 105, 'vname' => 'V105',
            'prevpid' => 11, 'old owner' => 'Bob', 'nextpid' => 20, 'new owner' => 'Cid',
            'prevtid' => 1, 'old tribe' => 'Alpha', 'nexttid' => 2, 'new tribe' => 'Beta',
            'timestamp' => '2026-01-06 12:00:00',
        ], $latest[1]->toArray());
    }

    /**
     * Subject 50 conquers $groups counterparts 51, 52, ... 7, 6, ... times (up to 7)
     * @param string $subject Conquers column with the subject's id
     * @param string $counterpart Conquers column with the counterpart's id
     */
    private function stats(string $subject, string $counterpart, int $groups): void
    {
        foreach (range(50, 50 + $groups) as $id) {
            Tribe::factory()->create(['id' => $id, 'name' => "T$id"]);
            Player::factory()->create(['id' => $id, 'name' => "P$id"]);
        }
        foreach (range(1, $groups) as $k) {
            foreach (range(1, 8 - $k) as $i) {
                Conquer::factory()->create([$subject => 50, $counterpart => 50 + $k]);
            }
        }
    }

    #[DataProvider('statsMethods')]
    public function test_stats_rank_up_to_6_counterparts(string $method, string $subject, string $counterpart, string $prefix, string $value): void
    {
        $this->stats($subject, $counterpart, 6);

        $this->assertSame(
            array_map(fn ($k) => ['num' => $k, 'id' => 50 + $k, 'name' => $prefix . (50 + $k), $value => 8 - $k], range(1, 6)),
            json_decode(json_encode($this->repository->$method(self::WORLD, 50)), true)
        );
    }

    #[DataProvider('statsMethods')]
    public function test_stats_sum_the_counterparts_after_the_6th_as_other(string $method, string $subject, string $counterpart, string $prefix, string $value): void
    {
        $this->stats($subject, $counterpart, 7);

        // The UNION with the SUM returns the counts as numeric strings
        $this->assertSame(
            array_merge(
                array_map(fn ($k) => ['num' => $k, 'id' => 50 + $k, 'name' => $prefix . (50 + $k), $value => (string) (8 - $k)], range(1, 6)),
                [['num' => 7, 'id' => 0, 'name' => 'Other', $value => '1']]
            ),
            json_decode(json_encode($this->repository->$method(self::WORLD, 50)), true)
        );
    }

    public function test_stats_without_conquers_are_empty(): void
    {
        foreach (array_column(self::statsMethods(), 0) as $method) {
            $this->assertSame([], $this->repository->$method(self::WORLD, 99)->all(), $method);
        }
    }

    public static function statsMethods(): array
    {
        return [
            'playerVsTribeGains' => ['playerVsTribeGains', 'nextpid', 'prevtid', 'T', 'gains'],
            'playerVsTribeLosses' => ['playerVsTribeLosses', 'prevpid', 'nexttid', 'T', 'losses'],
            'playerVsPlayerGains' => ['playerVsPlayerGains', 'nextpid', 'prevpid', 'P', 'gains'],
            'playerVsPlayerLosses' => ['playerVsPlayerLosses', 'prevpid', 'nextpid', 'P', 'losses'],
            'tribeVsTribeGains' => ['tribeVsTribeGains', 'nexttid', 'prevtid', 'T', 'gains'],
            'tribeVsTribeLosses' => ['tribeVsTribeLosses', 'prevtid', 'nexttid', 'T', 'losses'],
            'tribeVsPlayerGains' => ['tribeVsPlayerGains', 'nexttid', 'prevpid', 'P', 'gains'],
            'tribeVsPlayerLosses' => ['tribeVsPlayerLosses', 'prevtid', 'nextpid', 'P', 'losses'],
        ];
    }

    #[DataProvider('methods')]
    public function test_ignores_other_worlds(string $method, array $args): void
    {
        $expected = json_encode($this->repository->$method(self::WORLD, ...$args));
        World::factory()->create(['wid' => 'zz2']);
        $this->fixture('zz2', ' 2');
        Village::where('wid', 'zz2')->update(['x' => 1, 'y' => 2]);

        $this->assertSame($expected, json_encode($this->repository->$method(self::WORLD, ...$args)));
    }

    public static function methods(): array
    {
        // The stats subjects' counterparts have distinct counts, so the order is fixed
        return [
            'ofWorld' => ['ofWorld', ['', 1, 12]],
            'ofPlayer' => ['ofPlayer', [10, '', 1, 12]],
            'lossesOfPlayer' => ['lossesOfPlayer', [10, '', 1, 12]],
            'gainsOfPlayer' => ['gainsOfPlayer', [10, '', 1, 12]],
            'ofTribe' => ['ofTribe', [1, '', 1, 12]],
            'lossesOfTribe' => ['lossesOfTribe', [1, '', 1, 12]],
            'gainsOfTribe' => ['gainsOfTribe', [1, '', 1, 12]],
            'internalsOfTribe' => ['internalsOfTribe', [1, '', 1, 12]],
            'ofVillage' => ['ofVillage', [100, 1, 12]],
            'countLostByPlayer' => ['countLostByPlayer', [10]],
            'countGainedByPlayer' => ['countGainedByPlayer', [10]],
            'countLostByTribe' => ['countLostByTribe', [1]],
            'countGainedByTribe' => ['countGainedByTribe', [1]],
            'countInternalOfTribe' => ['countInternalOfTribe', [1]],
            'countTakeoversOfVillage' => ['countTakeoversOfVillage', [100]],
            'latest5' => ['latest5', []],
            'playerVsTribeGains' => ['playerVsTribeGains', [20]],
            'playerVsTribeLosses' => ['playerVsTribeLosses', [20]],
            'playerVsPlayerGains' => ['playerVsPlayerGains', [20]],
            'playerVsPlayerLosses' => ['playerVsPlayerLosses', [20]],
            'tribeVsTribeGains' => ['tribeVsTribeGains', [2]],
            'tribeVsTribeLosses' => ['tribeVsTribeLosses', [2]],
            'tribeVsPlayerGains' => ['tribeVsPlayerGains', [2]],
            'tribeVsPlayerLosses' => ['tribeVsPlayerLosses', [2]],
        ];
    }
}
