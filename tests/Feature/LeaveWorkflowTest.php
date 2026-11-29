<?php

use Matrich\Workflow\Models\WorkflowRun;

it('completes a 3-day leave after manager approval, without HR', function () {
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);

    expect($run->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    // HR step was skipped: days (3) is not > 5. The skip is only
    // logged once the run actually reaches the HR stage (after the
    // manager approves) — stages run in order, and a later step's rule
    // is evaluated when the run gets there, not at the start.
    expect($run->logs()->where('step_key', 'notify_hr')->where('status', 'skipped')->exists())->toBeTrue();
    expect($run->subject_data['leave_balance'])->toBe(17); // 20 - 3
    expect($run->subject_data['balance_deducted'])->toBeTrue();
});

it('waits for HR after the manager when leave is 7 days', function () {
    $run = startLeave(['days' => 7, 'leave_balance' => 20]);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);

    engine()->approve($run->fresh(), 'notify_hr', 3, 'approved');
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect($run->fresh()->subject_data['leave_balance'])->toBe(13);
});

it('skips HR for exactly 5 days, because the rule is days > 5', function () {
    $run = startLeave(['days' => 5, 'leave_balance' => 20]);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect($run->logs()->where('step_key', 'notify_hr')->where('status', 'skipped')->exists())->toBeTrue();
    expect($run->subject_data['leave_balance'])->toBe(15);
});

it('requires HR for 6 days, just over the threshold', function () {
    $run = startLeave(['days' => 6, 'leave_balance' => 20]);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);
    expect($run->fresh()->logs()->where('step_key', 'notify_hr')->where('status', 'waiting_approval')->exists())->toBeTrue();

    engine()->approve($run->fresh(), 'notify_hr', 3, 'approved');
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect($run->fresh()->subject_data['leave_balance'])->toBe(14);
});

it('fails a leave request with insufficient balance', function () {
    $run = startLeave(['days' => 10, 'leave_balance' => 2]);

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_FAILED);
    expect($run->subject_data['leave_balance'])->toBe(2); // nothing deducted
    expect($run->logs()->where('step_key', 'validate_leave_balance')->where('status', 'failed')->exists())->toBeTrue();
});

it('fails a leave request with zero days', function () {
    $run = startLeave(['days' => 0, 'leave_balance' => 20]);

    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_FAILED);
});

it('rejects the run when the manager rejects, and deducts nothing', function () {
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);

    engine()->reject($run->fresh(), 'notify_manager', 2, 'Not this week.');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_REJECTED);
    expect($run->subject_data['leave_balance'])->toBe(20); // nothing deducted
});

it('approving twice is idempotent: the balance is deducted exactly once', function () {
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);

    $first = engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    $second = engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');

    expect($second->id)->toBe($first->id);
    expect($run->fresh()->approvals()->where('step_key', 'notify_manager')->count())->toBe(1);
    expect($run->fresh()->subject_data['leave_balance'])->toBe(17); // deducted exactly once
});
