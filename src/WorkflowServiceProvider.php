<?php

namespace Matrich\Workflow;

use Illuminate\Support\ServiceProvider;
use Matrich\Workflow\Console\InstallLivewireBuilderCommand;
use Matrich\Workflow\Console\InstallReactBuilderCommand;
use Matrich\Workflow\Services\StepRegistry;
use Matrich\Workflow\Services\WorkflowEngine;

/**
 * Registers the workflow engine, the step registry and the package's
 * config, migrations and (optionally) routes with the host Laravel app.
 *
 * Install in two steps (see README.md):
 *   1. composer require matovu001/laravel-workflow
 *   2. php artisan vendor:publish --tag=workflow-config
 *      php artisan migrate
 */
class WorkflowServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/workflow.php', 'workflow');

        $this->app->singleton(StepRegistry::class, function ($app) {
            $registry = new StepRegistry();

            foreach ((array) config('workflow.steps', []) as $key => $class) {
                $registry->register($key, $class);
            }

            return $registry;
        });

        $this->app->singleton(WorkflowEngine::class, function ($app) {
            return new WorkflowEngine($app->make(StepRegistry::class));
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/workflow.php' => config_path('workflow.php'),
        ], 'workflow-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'workflow-migrations');

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // Workflow Builder UI (Blade + Tailwind): views are loadable as
        // workflow::... and publishable for customisation.
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'workflow');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/workflow'),
        ], 'workflow-views');

        if ((bool) config('workflow.load_routes', false)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/workflow.php');
        }

        if ((bool) config('workflow.ui.enabled', false)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/workflow-ui.php');
        }

        // Optional React Flow builder installer (auto-detects React apps
        // and asks before copying anything — see the command class).
        if ($this->app->runningInConsole()) {
            $this->commands([InstallReactBuilderCommand::class, InstallLivewireBuilderCommand::class]);
        }
    }
}
