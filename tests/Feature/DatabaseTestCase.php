<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Runs each test in a transaction on the testing database, after the migrations it misses
 */
abstract class DatabaseTestCase extends TestCase
{
    use DatabaseTransactions;

    private static bool $migrated = false;

    protected function setUpTraits()
    {
        $this->assertSame('testing', DB::connection()->getDatabaseName(), 'Database tests only run on the testing database');
        if (!self::$migrated) {
            $this->artisan('migrate')->assertSuccessful()->run();
            self::$migrated = true;
        }
        return parent::setUpTraits();
    }
}
