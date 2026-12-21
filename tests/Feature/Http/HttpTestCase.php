<?php

namespace Tests\Feature\Http;

use Illuminate\Support\Facades\Cache;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Base for HTTP tests: en109 counts as an existing world without a database
 */
abstract class HttpTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // EnsureWorldExists reads the known worlds from this cache key
        Cache::put('worlds.ids', ['en109']);
    }

    /**
     * Replaces a service with a spy that records every call and returns an empty array
     * @param string $class Class of the service
     * @return MockInterface The spy, for checking the calls after the request
     */
    protected function spyService(string $class): MockInterface
    {
        return $this->mock($class)->shouldIgnoreMissing([]);
    }

    /**
     * Query strings of a list endpoint with the filter, page and items the service must get
     */
    public static function paging(): array
    {
        return [
            'defaults' => ['', '', 1, 12],
            'empty arguments' => ['?page=&items=&filter=', '', 1, 12],
            'second page' => ['?page=2', '', 2, 12],
            'third page of 25' => ['?page=3&items=25', '', 3, 25],
            'first page of 100' => ['?items=100', '', 1, 100],
            'filter' => ['?filter=ab', 'ab', 1, 12],
            'uppercase filter' => ['?filter=AbC', 'abc', 1, 12],
            'final sigma' => ['?filter=' . rawurlencode('ΝΙΚΟΣ'), 'νικος', 1, 12],
            'fourth page of 50 with filter' => ['?page=4&items=50&filter=ab', 'ab', 4, 50],
        ];
    }
}
