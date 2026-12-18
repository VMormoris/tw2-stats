<?php

namespace Tests\Feature\Repositories;

use App\Models\World;
use Illuminate\Foundation\Testing\DatabaseTransactions;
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
}
