<?php

use Illuminate\Support\Facades\Event;
use Matrich\Workflow\Events\ApprovalRequested;
use Matrich\Workflow\Events\Approved;
use Matrich\Workflow\Events\Compensated;
use Matrich\Workflow\Events\Rejected;
use Matrich\Workflow\Events\StepCompleted;
use Matrich\Workflow\Events\WorkflowCompleted;
use Matrich\Workflow\Events\WorkflowFailed;
use Matrich\Workflow\Events\WorkflowStarted;
use Matrich\Workflow\Services\StepRegistry;
use Matrich\Workflow\Tests\Support\FailingNotifyAction;

it('fires WorkflowStarted, StepCompleted and ApprovalRequested when a workflow starts', function () {
    Event::fake();

    $run = startLeave(['days' => 3, 'leave_balance' => 20]);

    Event::assertDispatched(WorkflowStarted::class, fn ($event) => $event->run->id === $run->id);
    Event::assertDispatched(StepCompleted::class, fn ($event) => $event->context['step'] === 'validate_leave_balance');
    Event::assertDispatched(ApprovalRequested::class, fn ($event) => $event->context['step'] === 'notify_manager');
    Event::assertNotDispatched(WorkflowCompleted::class);
});

it('fires Approved and WorkflowCompleted when the last approval lands', function () {
    Event::fake();

    $run = startLeave(['days' => 3, 'leave_balance' => 20]);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');

    Event::assertDispatched(Approved::class, fn ($event) => $event->context['step'] === 'notify_manager');
    Event::assertDispatched(WorkflowCompleted::class, fn ($event) => $event->run->id === $run->id);
});

it('fires WorkflowFailed when a step fails', function () {
    Event::fake();

    startLeave(['days' => 10, 'leave_balance' => 2]);

    Event::assertDispatched(WorkflowFailed::class, fn ($event) => $event->context['step'] === 'validate_leave_balance');
    Event::assertNotDispatched(WorkflowCompleted::class);
});

it('fires Rejected when an approver rejects', function () {
    Event::fake();

    $run = startLeave(['days' => 3, 'leave_balance' => 20]);
    engine()->reject($run->fresh(), 'notify_manager', 2, 'No.');

    Event::assertDispatched(Rejected::class, fn ($event) => $event->context['step'] === 'notify_manager');
    Event::assertNotDispatched(WorkflowCompleted::class);
});

it('fires Compensated when a failing step undoes earlier steps', function () {
    Event::fake();
    app(StepRegistry::class)->register('notify_employee', FailingNotifyAction::class);

    $run = startLeave(['days' => 3, 'leave_balance' => 20]);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');

    Event::assertDispatched(WorkflowFailed::class);
    Event::assertDispatched(Compensated::class, fn ($event) => $event->run->id === $run->id);
});
