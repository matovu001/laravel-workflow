<?php

use Matrich\Workflow\Models\WorkflowRun;

it('completes a $100 expense after the manager, skipping finance', function () {
    $run = startExpense(['amount' => 100, 'description' => 'Team lunch']);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect($run->logs()->where('step_key', 'notify_finance')->where('status', 'skipped')->exists())->toBeTrue();
});

it('waits for finance after the manager when the expense is $750', function () {
    $run = startExpense(['amount' => 750, 'description' => 'Conference travel']);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);

    engine()->approve($run->fresh(), 'notify_finance', 4, 'approved');
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_COMPLETED);
});

it('skips finance for exactly $500, because the rule is amount > 500', function () {
    $run = startExpense(['amount' => 500, 'description' => 'Exactly at the threshold']);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect($run->logs()->where('step_key', 'notify_finance')->where('status', 'skipped')->exists())->toBeTrue();
});

it('requires finance for $501, just over the threshold', function () {
    $run = startExpense(['amount' => 501, 'description' => 'Just over the threshold']);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);

    engine()->approve($run->fresh(), 'notify_finance', 4, 'approved');
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_COMPLETED);
});

it('fails an expense with no amount', function () {
    $run = startExpense(['amount' => 0, 'description' => 'Nothing to claim']);

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_FAILED);
    expect($run->logs()->where('step_key', 'validate_expense')->where('status', 'failed')->exists())->toBeTrue();
});
