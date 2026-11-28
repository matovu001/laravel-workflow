<?php

use Matrich\Workflow\Exceptions\WorkflowException;
use Matrich\Workflow\Support\ExampleWorkflows;

it('snapshots the definition version the run started with', function () {
    $definition = ExampleWorkflows::leaveApproval();
    expect($definition->version)->toBe(1);

    $run = engine()->start('leave-approval', ['employee_id' => 1, 'days' => 3, 'leave_balance' => 20]);

    expect($run->definition_version)->toBe(1);
    expect($run->definition_slug)->toBe('leave-approval');
});

it('does not rewrite a running workflow when the definition version changes', function () {
    $definition = ExampleWorkflows::leaveApproval();

    $firstRun = engine()->start('leave-approval', ['employee_id' => 1, 'days' => 3, 'leave_balance' => 20]);
    expect($firstRun->definition_version)->toBe(1);

    // The admin publishes version 2 of the same workflow.
    $definition->update(['version' => 2]);

    $secondRun = engine()->start('leave-approval', ['employee_id' => 1, 'days' => 3, 'leave_balance' => 20]);
    expect($secondRun->definition_version)->toBe(2);

    // The first run still carries the version it started with.
    expect($firstRun->fresh()->definition_version)->toBe(1);
});

it('throws when the definition is inactive', function () {
    $definition = ExampleWorkflows::leaveApproval();
    $definition->update(['is_active' => false]);

    expect(fn () => engine()->start('leave-approval', ['employee_id' => 1, 'days' => 3, 'leave_balance' => 20]))
        ->toThrow(WorkflowException::class, "No active workflow definition 'leave-approval'");
});

it('throws when the definition does not exist at all', function () {
    expect(fn () => engine()->start('no-such-workflow', ['amount' => 1]))
        ->toThrow(WorkflowException::class, "No active workflow definition 'no-such-workflow'");
});
