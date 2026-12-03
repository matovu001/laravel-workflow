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

        // Enable the Workflow Builder UI in tests, without auth/session
        // middleware (Testbench has no user setup). A real app keeps the
        // default ['web', 'auth'] from config/workflow.php.
        $app['config']->set('workflow.ui.enabled', true);
        $app['config']->set('workflow.ui.middleware', []);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
