<?php

use Matrich\Workflow\Database\Seeders\ExampleWorkflowsSeeder;
use Matrich\Workflow\Models\WorkflowDefinition;

/*
 * Regression test for the bug found 2026-12-03: the seeder class lived
 * in database/seeders/ but composer.json only autoloaded src/, so in a
 * real consuming app `php artisan db:seed --class=ExampleWorkflowsSeeder`
 * failed with "Target class does not exist", even though every other
 * test passed (they call ExampleWorkflows directly, never the seeder).
 */

it('can autoload the example workflows seeder class', function () {
    expect(class_exists(ExampleWorkflowsSeeder::class))->toBeTrue();
});

it('seeds all three example workflows when the seeder runs', function () {
    (new ExampleWorkflowsSeeder)->run();

    expect(WorkflowDefinition::pluck('slug')->all())
        ->toContain('leave-approval')
        ->toContain('expense-approval')
        ->toContain('money-approval');
});
