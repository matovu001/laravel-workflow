<?php

use Matrich\Workflow\Models\WorkflowApproval;
use Matrich\Workflow\Models\WorkflowDefinition;
use Matrich\Workflow\Models\WorkflowDefinitionStep;
use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Support\ExampleWorkflows;

it('knows which run statuses are finished', function () {
    foreach (['completed', 'failed', 'rejected', 'compensated', 'cancelled'] as $status) {
        expect((new WorkflowRun(['status' => $status]))->isFinished())->toBeTrue();
    }

    foreach (['pending', 'running', 'waiting_approval'] as $status) {
        expect((new WorkflowRun(['status' => $status]))->isFinished())->toBeFalse();
    }
});

it('finds the active definition for a slug', function () {
    $definition = ExampleWorkflows::leaveApproval();

    expect(WorkflowDefinition::findActive('leave-approval')->id)->toBe($definition->id);
    expect(WorkflowDefinition::findActive('no-such-workflow'))->toBeNull();

    $definition->update(['is_active' => false]);
    expect(WorkflowDefinition::findActive('leave-approval'))->toBeNull();
});

it('knows when a step needs approval and when it is parallel', function () {
    $definition = ExampleWorkflows::moneyApproval();

    $manager = $definition->steps()->where('step_key', 'notify_manager')->first();
    expect($manager)->toBeInstanceOf(WorkflowDefinitionStep::class);
    expect($manager->requiresApproval())->toBeTrue();
    expect($manager->isParallel())->toBeTrue();
    expect($manager->approval_strategy)->toBe('all');

    $validate = $definition->steps()->where('step_key', 'validate_payment')->first();
    expect($validate->requiresApproval())->toBeFalse();
    expect($validate->isParallel())->toBeFalse();
});

it('knows when an approval has been decided', function () {
    $pending = new WorkflowApproval(['decision' => null]);
    expect($pending->isDecided())->toBeFalse();

    $decided = new WorkflowApproval(['decision' => 'approved']);
    expect($decided->isDecided())->toBeTrue();
});
