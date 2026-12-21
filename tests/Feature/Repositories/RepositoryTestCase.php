<?php

namespace Tests\Feature\Repositories;

use App\Models\World;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Runs each test in a transaction on the testing database, with an empty world
 * zz1 whose partitions are rolled back with the test's rows
 */
abstract class RepositoryTestCase extends TestCase
{
    use DatabaseTransactions;

    protected const WORLD = 'zz1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('testing', DB::connection()->getDatabaseName(), 'Repository tests only run on the testing database');
        World::factory()->create(['wid' => self::WORLD]);
    }

    /**
     * Checks a list's pages of 2 against the list on one page: the last page
     * holds the rest and the page after it is empty, with the same total
     * @param callable(int $page, int $items): LengthAwarePaginator $list The list
     * @param int $total Number of rows in the list
     */
    protected function assertPages(callable $list, int $total): void
    {
        $all = $list(1, 100);
        $this->assertSame($total, $all->total());
        $this->assertCount($total, $all->items());

        $last = intdiv($total + 1, 2);
        $page = $list($last, 2);
        $this->assertSame($total, $page->total());
        $this->assertEquals(array_slice($all->items(), ($last - 1) * 2), $page->items());

        $past = $list($last + 1, 2);
        $this->assertSame($total, $past->total());
        $this->assertSame([], $past->items());
    }

    /**
     * @param LengthAwarePaginator $page A page of a list
     * @param array $columns Columns to keep
     * @return array The page's rows with only the columns, in their order
     */
    protected function rows(LengthAwarePaginator $page, array $columns): array
    {
        return collect($page->items())->map(fn ($row) => collect($columns)->mapWithKeys(fn ($column) => [$column => $row->$column])->all())->all();
    }

    /**
     * @param LengthAwarePaginator $page A page of a list
     * @return array The ids of the page's rows, in their order
     */
    protected function ids(LengthAwarePaginator $page): array
    {
        return array_column($this->rows($page, ['id']), 'id');
    }

    /**
     * @param iterable $rows Rows of a query on the query builder
     * @return array The rows as arrays
     */
    protected function arrays(iterable $rows): array
    {
        return collect($rows)->map(fn ($row) => (array) $row)->all();
    }
}
