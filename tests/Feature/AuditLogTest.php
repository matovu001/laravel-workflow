<?php

use Matrich\Workflow\Services\StepRegistry;
use Matrich\Workflow\Tests\Support\FailingNotifyAction;

it('writes a log entry after every step of a completed leave request', function () {
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');

    $logs = $run->fresh()->logs()->orderBy('id')->get();

    // start, validate, manager asked, manager approved, manager done,
    // HR skipped, deduct, notify, complete — one row per checkpoint.
    expect($logs->pluck('step_key')->all())->toBe([
        'start',
        'validate_leave_balance',
        'notify_manager',
        'notify_manager',
        'notify_manager',
        'notify_hr',
        'deduct_leave_balance',
        'notify_employee',
        'complete',
    ]);
    expect($logs->pluck('status')->all())->toBe([
        'started',
        'completed',
        'waiting_approval',
        'approved',
        'completed',
        'skipped',
        'completed',
        'completed',
        'completed',
    ]);
});

it('logs skipped steps so a skipped step is visible, not silent', function () {
    $run = startExpense(['amount' => 100, 'description' => 'Team lunch']);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');

    $skipped = $run->fresh()->logs()->where('step_key', 'notify_finance')->where('status', 'skipped')->first();

    expect($skipped)->not->toBeNull();
    expect($skipped->message)->toContain('rule did not match');
});

it('logs approvals and rejections', function () {
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);
    engine()->reject($run->fresh(), 'notify_manager', 2, 'No.');

    $logs = $run->fresh()->logs();
    expect($logs->where('step_key', 'notify_manager')->where('status', 'rejected')->exists())->toBeTrue();
});

it('logs failures and compensations', function () {
    app(StepRegistry::class)->register('notify_employee', FailingNotifyAction::class);

    $run = startLeave(['days' => 3, 'leave_balance' => 20]);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');

    // Fetch the logs ONCE as a collection: calling ->where() several
    // times on the same query builder would ADD the conditions together
    // (step_key = A AND step_key = B can never match), so the second
    // assertion could never pass. A collection's where() returns a new
    // filtered collection each time, so this is safe to reuse.
    $logs = $run->fresh()->logs()->orderBy('id')->get();
    expect($logs->where('step_key', 'notify_employee')->where('status', 'failed')->isNotEmpty())->toBeTrue();
    expect($logs->where('step_key', 'deduct_leave_balance')->where('status', 'compensated')->isNotEmpty())->toBeTrue();
});
