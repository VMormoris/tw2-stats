<?php

namespace Tests\Feature\Http;

use Illuminate\Support\Facades\Cache;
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
}
