<?php

use Matrich\Workflow\Models\WorkflowDefinition;
use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Services\WorkflowEngine;
use Matrich\Workflow\Support\ExampleWorkflows;
use Matrich\Workflow\Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Pest bootstrap
|--------------------------------------------------------------------------
| Every test file in Feature/ and Unit/ uses the package TestCase:
| Orchestra Testbench, in-memory SQLite, package migrations, and the
| queue set to 'sync' (Jobs run immediately, unless the test fakes
| the queue itself). No test file needs to extend anything — just
| write it('does ...', function () { ... }).
|
| The helpers below are plain functions, available in every test.
| They build the three example workflows from the docs, so a test
| reads like the story it proves.
*/

uses(TestCase::class)->in('Feature', 'Unit');

/** The workflow engine, resolved from the container. */
function engine(): WorkflowEngine
{
    return app(WorkflowEngine::class);
}

/** Start a 3-day leave request (balance 20) and return the run. */
function startLeave(array $subject = []): WorkflowRun
{
    ExampleWorkflows::leaveApproval();

    return engine()->start('leave-approval', array_merge([
        'employee_id' => 1, 'days' => 3, 'leave_balance' => 20,
    ], $subject));
}

/** Start an expense approval and return the run. */
function startExpense(array $subject = []): WorkflowRun
{
    ExampleWorkflows::expenseApproval();

    return engine()->start('expense-approval', array_merge([
        'amount' => 100, 'description' => 'Team lunch',
    ], $subject));
}

/** Start a money approval and return the run. */
function startMoney(array $subject = []): WorkflowRun
{
    ExampleWorkflows::moneyApproval();

    return engine()->start('money-approval', array_merge([
        'amount' => 500, 'payee' => 'Supplier Ltd',
    ], $subject));
}

/**
 * Build a custom workflow definition from step rows, for tests that
 * need steps the examples do not have (parallel groups of three,
 * rule-gated steps, user-specific approvers, ...).
 *
 * Each step is an array like:
 *   ['step_key' => 'notify_manager', 'stage' => 2, 'sort_order' => 1,
 *    'approvers' => ['type' => 'role', 'role' => 'manager']]
 */
function makeWorkflow(string $slug, array $steps, int $version = 1): WorkflowDefinition
{
    $definition = WorkflowDefinition::create([
        'slug' => $slug, 'name' => $slug, 'version' => $version,
    ]);

    foreach ($steps as $step) {
        $definition->steps()->create($step);
    }

    return $definition;
}
