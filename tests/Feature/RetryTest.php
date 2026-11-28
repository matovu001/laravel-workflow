<?php

use Matrich\Workflow\Exceptions\WorkflowException;
use Matrich\Workflow\Jobs\NotifyApproverJob;
use Matrich\Workflow\Jobs\RunStepJob;
use Matrich\Workflow\Jobs\SendExternalApprovalJob;
use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Services\StepRegistry;
use Matrich\Workflow\Tests\Support\FailingNotifyAction;
use Matrich\Workflow\Tests\Support\FlakyNotifyAction;

beforeEach(function () {
    FlakyNotifyAction::$attempts = 0;
});

it('retries jobs up to three times with the configured backoff', function () {
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);

    $runStep = new RunStepJob($run->fresh());
    expect($runStep->tries)->toBe(3);
    expect($runStep->backoff())->toBe([10, 30, 60]);

    expect((new NotifyApproverJob($run->fresh(), 'notify_manager'))->tries)->toBe(3);
    expect((new NotifyApproverJob($run->fresh(), 'notify_manager'))->backoff())->toBe([10, 30, 60]);
    expect((new SendExternalApprovalJob($run->fresh(), 'notify_treasurer'))->tries)->toBe(3);
});

it('retries a failed run and completes when the step succeeds on the second attempt', function () {
    // The final notification fails once, then succeeds.
    app(StepRegistry::class)->register('notify_employee', FlakyNotifyAction::class);

    $run = startLeave(['days' => 3, 'leave_balance' => 20]);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_FAILED);
    expect($run->subject_data['leave_balance'])->toBe(20); // deduction was compensated
    expect(FlakyNotifyAction::$attempts)->toBe(1);

    $run = engine()->retry($run);

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect(FlakyNotifyAction::$attempts)->toBe(2);
    // The compensated deduction ran again on retry, so the balance is
    // deducted exactly once in the end.
    expect($run->subject_data['leave_balance'])->toBe(17);
    expect($run->subject_data['balance_deducted'])->toBeTrue();
});

it('marks the run failed when a step keeps failing', function () {
    app(StepRegistry::class)->register('notify_employee', FailingNotifyAction::class);

    $run = startLeave(['days' => 3, 'leave_balance' => 20]);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_FAILED);
    expect($run->logs()->where('step_key', 'notify_employee')->where('status', 'failed')->exists())->toBeTrue();
    // The failure was compensated (the deduction was undone), and the
    // run is still marked failed — not silently "compensated".
    expect($run->logs()->where('status', 'compensated')->exists())->toBeTrue();
});

it('refuses to retry a run that is not failed', function () {
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);

    expect(fn () => engine()->retry($run->fresh()))
        ->toThrow(WorkflowException::class, 'Only a failed run can be retried');
});

it('does not compensate the same step twice when a retried run fails again', function () {
    // Fails every time, so the run fails, is retried, and fails again.
    app(StepRegistry::class)->register('notify_employee', FailingNotifyAction::class);

    $run = startLeave(['days' => 3, 'leave_balance' => 20]);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    expect($run->fresh()->subject_data['leave_balance'])->toBe(20); // compensated once

    engine()->retry($run->fresh());
    $run = $run->fresh();

    expect($run->status)->toBe(WorkflowRun::STATUS_FAILED);
    // The days were put back exactly once — not twice (which would
    // have made the balance 23).
    expect($run->subject_data['leave_balance'])->toBe(20);
});
