<?php

use Matrich\Workflow\Models\WorkflowDefinition;
use Matrich\Workflow\Support\ExampleWorkflows;

/** A valid form payload for a 2-step workflow, as the UI submits it. */
function uiPayload(array $overrides = []): array
{
    return array_merge([
        'slug' => 'document-approval',
        'name' => 'Document Approval',
        'version' => 1,
        'is_active' => '1',
        'steps' => [
            [
                'step_key' => 'validate_expense', 'stage' => 1, 'sort_order' => 1,
                'approver_type' => 'none', 'approver_value' => '',
                'rule_field' => '', 'rule_operator' => '', 'rule_value' => '',
                'parallel_group' => '', 'approval_strategy' => 'all',
                'compensates' => '', 'is_active' => '1',
            ],
            [
                'step_key' => 'notify_hr', 'stage' => 2, 'sort_order' => 1,
                'approver_type' => 'role', 'approver_value' => 'hr',
                'rule_field' => 'days', 'rule_operator' => '>', 'rule_value' => '5',
                'parallel_group' => '', 'approval_strategy' => 'all',
                'compensates' => '', 'is_active' => '1',
            ],
        ],
    ], $overrides);
}

it('lists workflows on the UI index page', function () {
    ExampleWorkflows::leaveApproval();

    $this->get('/workflow-ui')
        ->assertOk()
        ->assertSee('leave-approval')
        ->assertSee('Leave Approval');
});

it('shows the create form with the registered step keys', function () {
    $this->get('/workflow-ui/create')
        ->assertOk()
        ->assertSee('notify_manager')
        ->assertSee('validate_leave_balance');
});

it('creates a workflow with steps, approvers and a rule from the UI', function () {
    $this->post('/workflow-ui', uiPayload())->assertRedirect('/workflow-ui');

    $definition = WorkflowDefinition::where('slug', 'document-approval')->first();
    expect($definition)->not->toBeNull()
        ->and($definition->is_active)->toBeTrue()
        ->and($definition->steps)->toHaveCount(2);

    $hr = $definition->steps->firstWhere('step_key', 'notify_hr');
    expect($hr->approvers)->toBe(['type' => 'role', 'role' => 'hr'])
        ->and($hr->rule)->toBe(['field' => 'days', 'operator' => '>', 'value' => 5]);

    $first = $definition->steps->firstWhere('step_key', 'validate_expense');
    expect($first->approvers)->toBeNull()
        ->and($first->rule)->toBeNull();

    // And the workflow the UI just defined can actually be started.
    // days = 7 matches the HR step's rule (days > 5), so it pauses there.
    $run = engine()->start('document-approval', ['days' => 7, 'amount' => 100]);
    expect($run->status)->toBe('waiting_approval');
});

it('rejects a step key that is not in the registry', function () {
    $payload = uiPayload();
    $payload['steps'][0]['step_key'] = 'not_a_real_step';

    $this->post('/workflow-ui', $payload)->assertSessionHasErrors('steps.0.step_key');
    expect(WorkflowDefinition::where('slug', 'document-approval')->exists())->toBeFalse();
});

it('rejects a duplicate slug and version', function () {
    ExampleWorkflows::leaveApproval();

    $this->post('/workflow-ui', uiPayload(['slug' => 'leave-approval', 'version' => 1]))
        ->assertSessionHasErrors('version');
});

it('updates a workflow and replaces its steps', function () {
    $definition = ExampleWorkflows::leaveApproval();
    $payload = uiPayload(['slug' => 'leave-approval', 'version' => 1, 'name' => 'Leave Approval v1 edited']);

    $this->put("/workflow-ui/{$definition->id}", $payload)->assertRedirect('/workflow-ui');

    $definition->refresh();
    expect($definition->name)->toBe('Leave Approval v1 edited')
        ->and($definition->steps)->toHaveCount(2)
        ->and($definition->steps->firstWhere('step_key', 'notify_hr'))->not->toBeNull();
});

it('toggles a workflow inactive and active', function () {
    $definition = ExampleWorkflows::leaveApproval();

    $this->post("/workflow-ui/{$definition->id}/toggle");
    expect($definition->fresh()->is_active)->toBeFalse();

    $this->post("/workflow-ui/{$definition->id}/toggle");
    expect($definition->fresh()->is_active)->toBeTrue();
});

it('duplicates a workflow as a new active version and deactivates the old one', function () {
    $definition = ExampleWorkflows::leaveApproval();

    $this->post("/workflow-ui/{$definition->id}/duplicate")->assertRedirect('/workflow-ui');

    $copy = WorkflowDefinition::where('slug', 'leave-approval')->where('version', 2)->first();
    expect($copy)->not->toBeNull()
        ->and($copy->is_active)->toBeTrue()
        ->and($copy->steps)->toHaveCount($definition->steps->count())
        ->and($definition->fresh()->is_active)->toBeFalse();
});

it('deletes a workflow and its steps', function () {
    $definition = ExampleWorkflows::leaveApproval();

    $this->delete("/workflow-ui/{$definition->id}")->assertRedirect('/workflow-ui');

    expect(WorkflowDefinition::find($definition->id))->toBeNull()
        ->and($definition->steps()->count())->toBe(0);
});
