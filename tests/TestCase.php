<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $db = DB::connection();
        if ($db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:') {
            return;
        }
        if (! app()->environment('testing') || $db->getDriverName() !== 'mysql' || $db->getDatabaseName() !== 'utility_businesses_test' || $db->getConfig('host') !== '127.0.0.1' || $db->getConfig('username') !== 'utility_tests') {
            throw new \LogicException('Refusing to reset a non-test database.');
        }
        // MySQL auto-increment counters survive a rollback. Rebuild the disposable schema.
        RefreshDatabaseState::$migrated = false;
    }
}
