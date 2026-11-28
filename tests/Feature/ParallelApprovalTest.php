<?php

use Matrich\Workflow\Models\WorkflowRun;

/**
 * Builds a money-style workflow with THREE parallel approvers in one
 * group, so the 'majority' strategy (2 of 3) can be tested. The
 * example money workflow only has two approvers, where 'majority'
 * and 'all' mean the same thing.
 */
function threeApproverWorkflow(string $strategy = 'majority'): void
{
    makeWorkflow('three-approver-money', [
        ['step_key' => 'validate_payment', 'stage' => 1, 'sort_order' => 1],
        ['step_key' => 'notify_manager', 'stage' => 2, 'sort_order' => 1,
            'parallel_group' => 'approvers', 'approval_strategy' => $strategy,
            'approvers' => ['type' => 'role', 'role' => 'manager']],
        ['step_key' => 'notify_finance', 'stage' => 2, 'sort_order' => 2,
            'parallel_group' => 'approvers', 'approval_strategy' => $strategy,
            'approvers' => ['type' => 'role', 'role' => 'finance']],
        ['step_key' => 'notify_hr', 'stage' => 2, 'sort_order' => 3,
            'parallel_group' => 'approvers', 'approval_strategy' => $strategy,
            'approvers' => ['type' => 'role', 'role' => 'hr']],
        ['step_key' => 'release_payment', 'stage' => 3, 'sort_order' => 1,
            'compensates' => 'release_payment'],
        ['step_key' => 'notify_employee', 'stage' => 4, 'sort_order' => 1],
    ]);
}

it('waits for both approvers when the parallel strategy is all', function () {
    // $500: below the $1,000 external threshold, so no treasurer step.
    $run = startMoney(['amount' => 500, 'payee' => 'Supplier Ltd']);
    expect($run->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    // Finance has not approved yet: still waiting.
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);

    engine()->approve($run->fresh(), 'notify_finance', 4, 'approved');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect($run->subject_data['payment_released'])->toBeTrue();
});

it('completes after one approval when the parallel strategy is any', function () {
    // Switch the parallel group to 'any' for this run's definition.
    $run = startMoney(['amount' => 500, 'payee' => 'Supplier Ltd']);
    $run->definition->steps()->where('stage', 2)->update(['approval_strategy' => 'any']);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect($run->subject_data['payment_released'])->toBeTrue();
    // Finance never approved, but 'any' was satisfied by the manager.
    expect($run->approvals()->where('step_key', 'notify_finance')->whereNull('decision')->exists())->toBeTrue();
});

it('completes after two of three approvals when the strategy is majority', function () {
    threeApproverWorkflow('majority');
    $run = engine()->start('three-approver-money', ['amount' => 500, 'payee' => 'Supplier Ltd']);

    expect($run->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    // One of three is not a majority: still waiting.
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);

    engine()->approve($run->fresh(), 'notify_finance', 4, 'approved');
    // Two of three is a majority: the run completes without HR.
    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect($run->subject_data['payment_released'])->toBeTrue();
    expect($run->approvals()->where('step_key', 'notify_hr')->whereNull('decision')->exists())->toBeTrue();
});

it('waits for all three approvers when the strategy is all', function () {
    threeApproverWorkflow('all');
    $run = engine()->start('three-approver-money', ['amount' => 500, 'payee' => 'Supplier Ltd']);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    engine()->approve($run->fresh(), 'notify_finance', 4, 'approved');
    // Two of three is not 'all': still waiting.
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);

    engine()->approve($run->fresh(), 'notify_hr', 3, 'approved');
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_COMPLETED);
});

it('rejects the whole run when one parallel approver rejects', function () {
    $run = startMoney(['amount' => 500, 'payee' => 'Supplier Ltd']);

    engine()->reject($run->fresh(), 'notify_manager', 2, 'Do not pay this supplier.');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_REJECTED);
    expect($run->subject_data['payment_released'] ?? false)->toBeFalse();
});
