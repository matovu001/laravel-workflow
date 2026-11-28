<?php

use Matrich\Workflow\Actions\ValidateLeaveBalanceAction;
use Matrich\Workflow\Exceptions\StepNotFoundException;
use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Services\StepRegistry;
use Matrich\Workflow\Tests\Support\CustomStepAction;

it('resolves registered actions and rejects unknown keys', function () {
    $registry = new StepRegistry();
    $registry->register('validate_leave_balance', ValidateLeaveBalanceAction::class);

    expect($registry->has('validate_leave_balance'))->toBeTrue();
    expect($registry->make('validate_leave_balance'))->toBeInstanceOf(ValidateLeaveBalanceAction::class);
    expect($registry->resolve('validate_leave_balance'))->toBe(ValidateLeaveBalanceAction::class);

    expect(fn () => $registry->make('does_not_exist'))->toThrow(StepNotFoundException::class);
    expect($registry->has('does_not_exist'))->toBeFalse();
});

it('registers the example steps from config', function () {
    $registry = app(StepRegistry::class);

    foreach (['validate_leave_balance', 'notify_manager', 'notify_hr', 'deduct_leave_balance', 'notify_employee', 'validate_expense', 'notify_finance', 'validate_payment', 'notify_treasurer', 'release_payment'] as $key) {
        expect($registry->has($key))->toBeTrue();
    }

    expect($registry->all())->toHaveCount(10);
});

it('runs a custom action registered at runtime', function () {
    app(StepRegistry::class)->register('my_custom_step', CustomStepAction::class);

    makeWorkflow('custom-step', [
        ['step_key' => 'my_custom_step', 'stage' => 1, 'sort_order' => 1],
    ]);

    $run = engine()->start('custom-step', []);

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect($run->subject_data['custom_ran'])->toBeTrue();
    expect($run->logs()->where('step_key', 'my_custom_step')->where('status', 'completed')->exists())->toBeTrue();
});

it('throws a clear error when a workflow step has no action registered', function () {
    makeWorkflow('missing-action', [
        ['step_key' => 'no_such_step', 'stage' => 1, 'sort_order' => 1],
    ]);

    expect(fn () => engine()->start('missing-action', []))
        ->toThrow(StepNotFoundException::class, "No Action registered for workflow step 'no_such_step'");
});
