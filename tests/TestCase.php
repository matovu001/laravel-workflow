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

        // Load the package's own routes in tests, so the signed external
        // approval links exist (SendExternalApprovalJob builds a signed
        // URL to the 'workflow.external-approval.show' route). In a real
        // app these routes are off by default — see config/workflow.php.
        $app['config']->set('workflow.load_routes', true);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
