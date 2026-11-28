<?php

namespace Matrich\Workflow\Tests;

use Matrich\Workflow\WorkflowServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

/** Base test case: in-memory SQLite, package migrations, fake queue. */
abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [WorkflowServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('queue.default', 'sync');
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
