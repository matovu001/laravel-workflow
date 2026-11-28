<?php

use Matrich\Workflow\Exceptions\ApprovalException;
use Matrich\Workflow\Models\WorkflowRun;

it('lets any user holding the manager role approve a role-based step', function () {
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);

    $approval = engine()->approve($run->fresh(), 'notify_manager', 2, 'approved', 'Looks good.');

    // The role row is claimed by the user who decided it, and the
    // decision, comment and time are recorded on it.
    expect($approval->decision)->toBe('approved');
    expect($approval->comment)->toBe('Looks good.');
    expect($approval->approver_type)->toBe('role');
    expect($approval->approver_id)->toBe(2);
    expect($approval->decided_at)->not->toBeNull();
});

it('records a rejection with the approver and comment', function () {
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);

    $approval = engine()->reject($run->fresh(), 'notify_manager', 2, 'Not this week.');

    expect($approval->decision)->toBe('rejected');
    expect($approval->comment)->toBe('Not this week.');
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_REJECTED);
});

it('throws when approving a step that has no pending approval for that approver', function () {
    // This workflow addresses its approval to user 2 specifically —
    // user 999 was never asked, so they cannot decide it.
    makeWorkflow('user-specific-approval', [
        ['step_key' => 'validate_leave_balance', 'stage' => 1, 'sort_order' => 1],
        ['step_key' => 'notify_manager', 'stage' => 2, 'sort_order' => 1,
            'approvers' => ['type' => 'user', 'id' => 2]],
        ['step_key' => 'notify_employee', 'stage' => 3, 'sort_order' => 1],
    ]);

    $run = engine()->start('user-specific-approval', ['days' => 1, 'leave_balance' => 20]);

    expect(fn () => engine()->approve($run->fresh(), 'notify_manager', 999, 'approved'))
        ->toThrow(ApprovalException::class, 'No pending approval');

    // The right user can still approve afterwards.
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_COMPLETED);
});

it('throws when approving a step that needs no approval', function () {
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);

    // validate_leave_balance already completed; there is no approval
    // row for it at all.
    expect(fn () => engine()->approve($run->fresh(), 'validate_leave_balance', 2, 'approved'))
        ->toThrow(ApprovalException::class, 'No pending approval');
});

it('throws on an invalid decision', function () {
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);

    expect(fn () => engine()->approve($run->fresh(), 'notify_manager', 2, 'maybe'))
        ->toThrow(ApprovalException::class, "Decision must be 'approved' or 'rejected'");
});

it('does not let a second user overturn the first decision on the same step', function () {
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);

    $first = engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    $second = engine()->approve($run->fresh(), 'notify_manager', 7, 'approved');

    // The first decision stands, even from a different user.
    expect($second->id)->toBe($first->id);
    expect($second->decision)->toBe('approved');
    expect($run->fresh()->approvals()->where('step_key', 'notify_manager')->count())->toBe(1);
});
