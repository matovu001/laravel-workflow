<?php

use Matrich\Workflow\Models\WorkflowRun;

it('completes a $500 payment after manager and finance approve, skipping the treasurer', function () {
    // $500 is below the $1,000 external threshold, so no treasurer step.
    $run = startMoney(['amount' => 500, 'payee' => 'Supplier Ltd']);

    expect($run->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    engine()->approve($run->fresh(), 'notify_finance', 4, 'approved');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect($run->subject_data['payment_released'])->toBeTrue();
    expect($run->logs()->where('step_key', 'notify_treasurer')->where('status', 'skipped')->exists())->toBeTrue();
});

it('skips the treasurer for exactly $1,000, because the rule is amount > 1000', function () {
    $run = startMoney(['amount' => 1000, 'payee' => 'Supplier Ltd']);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    engine()->approve($run->fresh(), 'notify_finance', 4, 'approved');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect($run->subject_data['payment_released'])->toBeTrue();
    expect($run->logs()->where('step_key', 'notify_treasurer')->where('status', 'skipped')->exists())->toBeTrue();
});

it('fails a payment with no amount', function () {
    $run = startMoney(['amount' => 0, 'payee' => 'Supplier Ltd']);

    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_FAILED);
});

it('fails a payment with no payee', function () {
    $run = startMoney(['amount' => 500, 'payee' => null]);

    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_FAILED);
});
