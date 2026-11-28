<?php

use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Services\StepRegistry;
use Matrich\Workflow\Tests\Support\FailingNotifyAction;
use Matrich\Workflow\Tests\Support\RecordStepAction;

it('compensates in reverse after a failing step, putting the leave days back', function () {
    // Make the final notification fail, after the balance was deducted.
    app(StepRegistry::class)->register('notify_employee', FailingNotifyAction::class);

    $run = startLeave(['days' => 3, 'leave_balance' => 20]);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');

    $run = $run->fresh();
    // The run failed, and the deduction was undone (compensated).
    expect($run->status)->toBe(WorkflowRun::STATUS_FAILED);
    expect($run->subject_data['leave_balance'])->toBe(20); // days put back
    expect($run->subject_data['balance_deducted'])->toBeFalse();
    expect($run->logs()->where('status', 'compensated')->exists())->toBeTrue();
    expect($run->logs()->where('step_key', 'notify_employee')->where('status', 'failed')->exists())->toBeTrue();
});

it('compensates a released payment when a later step fails', function () {
    // $500 money: no treasurer. Make the final notification fail, after
    // the payment was released.
    app(StepRegistry::class)->register('notify_employee', FailingNotifyAction::class);

    $run = startMoney(['amount' => 500, 'payee' => 'Supplier Ltd']);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    engine()->approve($run->fresh(), 'notify_finance', 4, 'approved');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_FAILED);
    expect($run->subject_data['payment_released'])->toBeFalse(); // payment un-released
    expect($run->logs()->where('step_key', 'release_payment')->where('status', 'compensated')->exists())->toBeTrue();
});

it('compensates steps in reverse order: last completed is undone first', function () {
    app(StepRegistry::class)->register('step_a', RecordStepAction::class);
    app(StepRegistry::class)->register('step_b', RecordStepAction::class);
    app(StepRegistry::class)->register('step_fail', FailingNotifyAction::class);

    makeWorkflow('reverse-compensation', [
        ['step_key' => 'step_a', 'stage' => 1, 'sort_order' => 1,
            'config' => ['name' => 'a'], 'compensates' => 'step_a'],
        ['step_key' => 'step_b', 'stage' => 2, 'sort_order' => 1,
            'config' => ['name' => 'b'], 'compensates' => 'step_b'],
        ['step_key' => 'step_fail', 'stage' => 3, 'sort_order' => 1],
    ]);

    $run = engine()->start('reverse-compensation', ['order' => []]);

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_FAILED);
    // Ran a, then b — then undid b, then a. Reverse order, not a, b.
    expect($run->subject_data['order'])->toBe(['ran:a', 'ran:b', 'undid:b', 'undid:a']);
});

it('does not compensate a step that has no compensating action', function () {
    app(StepRegistry::class)->register('notify_employee', FailingNotifyAction::class);

    // Manager rejection happens before any side effect: nothing to undo.
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);
    engine()->reject($run->fresh(), 'notify_manager', 2, 'No.');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_REJECTED);
    expect($run->subject_data['leave_balance'])->toBe(20);
    expect($run->logs()->where('status', 'compensated')->exists())->toBeFalse();
});
