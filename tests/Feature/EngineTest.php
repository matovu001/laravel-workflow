<?php

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Matrich\Workflow\Actions\DeductLeaveBalanceAction;
use Matrich\Workflow\Actions\ReleasePaymentAction;
use Matrich\Workflow\Jobs\NotifyApproverJob;
use Matrich\Workflow\Jobs\ProcessExternalApprovalJob;
use Matrich\Workflow\Jobs\RunStepJob;
use Matrich\Workflow\Jobs\SendExternalApprovalJob;
use Matrich\Workflow\Models\ExternalApprovalToken;
use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Support\ExampleWorkflows;

it('loads the package config defaults', function () {
    expect(config('workflow.tables.definitions'))->toBe('workflow_definitions');
    expect(config('workflow.tables.definition_steps'))->toBe('workflow_definition_steps');
    expect(config('workflow.tables.runs'))->toBe('workflow_runs');
    expect(config('workflow.tables.run_logs'))->toBe('workflow_run_logs');
    expect(config('workflow.tables.approvals'))->toBe('workflow_approvals');
    expect(config('workflow.tables.external_tokens'))->toBe('workflow_external_approval_tokens');
    expect(config('workflow.queue'))->toBe('default');
    expect(config('workflow.job_tries'))->toBe(3);
    expect(config('workflow.job_backoff'))->toBe([10, 30, 60]);
    expect(config('workflow.external_approval.token_ttl_hours'))->toBe(72);
    expect(config('workflow.external_approval.route_prefix'))->toBe('workflow/external-approval');
    // The package default is false (routes are off unless the host app
    // opts in). Tests switch it on — see TestCase::defineEnvironment —
    // so the signed external-approval links exist here.
    expect(config('workflow.load_routes'))->toBeTrue();
    expect(config('workflow.steps'))->toHaveKeys([
        'validate_leave_balance', 'notify_manager', 'notify_hr',
        'deduct_leave_balance', 'notify_employee', 'validate_expense',
        'notify_finance', 'validate_payment', 'notify_treasurer',
        'release_payment',
    ]);
});

it('queues a RunStepJob when a workflow is started async', function () {
    Queue::fake();
    ExampleWorkflows::leaveApproval();

    $run = engine()->startAsync('leave-approval', ['employee_id' => 1, 'days' => 3, 'leave_balance' => 20]);

    // startAsync() still runs the workflow inline first (it pauses at
    // the manager step), then queues a Job to resume it later.
    expect($run->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);
    Queue::assertPushed(RunStepJob::class, fn ($job) => $job->run->id === $run->id);
    Queue::assertPushed(NotifyApproverJob::class, fn ($job) => $job->stepKey === 'notify_manager');
});

it('resumes a waiting workflow from its checkpoint when the queued job runs', function () {
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);
    expect($run->fresh()->approvals()->where('step_key', 'notify_manager')->count())->toBe(1);

    // The queued Job re-runs the engine: it must pick up where the run
    // paused, not start over and not notify the manager twice.
    (new RunStepJob($run->fresh()))->handle(engine());

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);
    expect($run->approvals()->where('step_key', 'notify_manager')->count())->toBe(1);
});

it('deducts the leave balance only once, even if the step runs twice', function () {
    $run = startLeave(['days' => 3, 'leave_balance' => 20]);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    expect($run->fresh()->subject_data['leave_balance'])->toBe(17);

    // A retry (or a double-dispatched Job) runs the step again.
    $result = (new DeductLeaveBalanceAction())->handle($run->fresh(), []);
    expect($result->isOk())->toBeTrue();
    expect($run->fresh()->subject_data['leave_balance'])->toBe(17); // still 17, not 14
});

it('releases a payment only once, even if the step runs twice', function () {
    $run = startMoney(['amount' => 500, 'payee' => 'Supplier Ltd']);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    engine()->approve($run->fresh(), 'notify_finance', 4, 'approved');
    expect($run->fresh()->subject_data['payment_released'])->toBeTrue();

    $result = (new ReleasePaymentAction())->handle($run->fresh(), []);
    expect($result->isOk())->toBeTrue();
    expect($run->fresh()->subject_data['payment_released'])->toBeTrue();
});

it('notifies an approver through the queued job', function () {
    Log::spy();

    $run = startLeave(['days' => 3, 'leave_balance' => 20]);

    // The manager notification Job ran inline (sync queue) when the
    // workflow paused. It logs instead of sending real mail — the host
    // app replaces the Log call with its own Mail / Notification.
    Log::shouldHaveReceived('info');
});

it('creates the external approval token and link through its job', function () {
    $run = startMoney([
        'amount' => 1500, 'payee' => 'Supplier Ltd',
        'external_approver_email' => 'treasurer@example.com',
    ]);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    engine()->approve($run->fresh(), 'notify_finance', 4, 'approved');

    // The token already exists (the sync queue ran the Job). Remove it
    // and run the Job directly to prove the Job itself creates it.
    ExternalApprovalToken::query()->delete();
    (new SendExternalApprovalJob($run->fresh(), 'notify_treasurer', []))->handle();

    $token = ExternalApprovalToken::where('run_id', $run->id)->where('step_key', 'notify_treasurer')->first();
    expect($token)->not->toBeNull();
    expect($token->approver_email)->toBe('treasurer@example.com');
    expect($token->isUsable())->toBeTrue();
});

it('records an external decision through its job', function () {
    $run = startMoney([
        'amount' => 1500, 'payee' => 'Supplier Ltd',
        'external_approver_email' => 'treasurer@example.com',
    ]);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    engine()->approve($run->fresh(), 'notify_finance', 4, 'approved');

    (new ProcessExternalApprovalJob($run->fresh(), 'notify_treasurer', 'approved'))->handle(engine());

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect($run->subject_data['payment_released'])->toBeTrue();
});
