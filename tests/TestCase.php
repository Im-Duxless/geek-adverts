<?php
namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    protected function beforeRefreshingDatabase(): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'mysql' || $connection->getDatabaseName() !== 'geek_adverts_test') {
            throw new \RuntimeException('Тесты требуют отдельную базу geek_adverts_test.');
        }
    }
}
