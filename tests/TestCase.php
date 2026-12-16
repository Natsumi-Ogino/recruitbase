<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $environment = $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? null;
        $database = $_ENV['DB_DATABASE'] ?? $_SERVER['DB_DATABASE'] ?? null;

        if ($environment !== 'testing' || $database !== 'testing') {
            throw new \RuntimeException('Database tests must run only with APP_ENV=testing and DB_DATABASE=testing.');
        }

        parent::setUp();

        if (! app()->environment('testing') || config('database.connections.mysql.database') !== 'testing') {
            throw new \RuntimeException('The Laravel test environment is not connected to the dedicated testing database.');
        }
    }
}
