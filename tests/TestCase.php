<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $connection = $app['db']->connection();

        if (! $app->environment('testing') || $app->configurationIsCached()
            || ! in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)
            || ! preg_match('/_(test|ci)\z/', $connection->getDatabaseName())) {
            throw new RuntimeException('Tests require an uncached MySQL or MariaDB database ending in _test or _ci.');
        }

        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        return $app;
    }
}
