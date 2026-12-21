<?php

namespace Tests\Feature\Services;

use Tests\Feature\Repositories\RepositoryTestCase;

/**
 * Runs the services on the testing database, like the repository tests, with
 * the time frozen on the 11th at 14:00: yesterday is the 10th, now-3d the 8th
 * at 14:00 and now-7d the 4th at 14:00
 */
abstract class ServiceTestCase extends RepositoryTestCase
{
    /**
     * Keys of a page of a list, as the paginator's toArray() gives them
     */
    protected const PAGE_KEYS = [
        'current_page', 'data', 'first_page_url', 'from', 'last_page', 'last_page_url', 'links',
        'next_page_url', 'path', 'per_page', 'prev_page_url', 'to', 'total',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-01-11 14:00:00');
    }

    /**
     * Checks a page of a list as the services return it
     * @param array $response The page
     * @param int $total Number of rows in the list
     * @param string $column A column of the rows
     * @param array $values The column's values in the page's rows, in their order
     * @param array $extra Keys the service adds to the page's
     */
    protected function assertPage(array $response, int $total, string $column, array $values, array $extra = []): void
    {
        $this->assertEqualsCanonicalizing(array_merge(self::PAGE_KEYS, $extra), array_keys($response));
        $this->assertSame($total, $response['total']);
        // Eloquent rows come as arrays, query builder rows as objects
        $this->assertSame($values, array_map(fn ($row) => ((array) $row)[$column], $response['data']));
    }
}
