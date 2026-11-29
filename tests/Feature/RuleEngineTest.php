<?php

use Matrich\Workflow\Actions\NotifyEmployeeAction;
use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Services\StepRegistry;

/**
 * A workflow whose steps are each gated by a rule on a different
 * subject field. The steps all run the same harmless Action (notify
 * the employee), so the test can see exactly which steps ran and
 * which were skipped, purely from the rule.
 */
function ruleRoutingWorkflow(): void
{
    foreach (['route_by_amount', 'route_by_qualification', 'route_by_role', 'route_by_department', 'route_by_country', 'route_by_days', 'route_by_all', 'route_by_any'] as $key) {
        app(StepRegistry::class)->register($key, NotifyEmployeeAction::class);
    }

    makeWorkflow('rule-routing', [
        ['step_key' => 'validate_expense', 'stage' => 1, 'sort_order' => 1],
        ['step_key' => 'route_by_amount', 'stage' => 2, 'sort_order' => 1,
            'rule' => ['field' => 'amount', 'operator' => '>', 'value' => 500]],
        ['step_key' => 'route_by_qualification', 'stage' => 3, 'sort_order' => 1,
            'rule' => ['field' => 'qualification', 'operator' => 'in', 'value' => ['CPA', 'ACCA']]],
        ['step_key' => 'route_by_role', 'stage' => 4, 'sort_order' => 1,
            'rule' => ['field' => 'role', 'operator' => '=', 'value' => 'manager']],
        ['step_key' => 'route_by_department', 'stage' => 5, 'sort_order' => 1,
            'rule' => ['field' => 'department', 'operator' => '=', 'value' => 'finance']],
        ['step_key' => 'route_by_country', 'stage' => 6, 'sort_order' => 1,
            'rule' => ['field' => 'country', 'operator' => '=', 'value' => 'UG']],
        ['step_key' => 'route_by_days', 'stage' => 7, 'sort_order' => 1,
            'rule' => ['field' => 'days', 'operator' => '>=', 'value' => 5]],
        ['step_key' => 'route_by_all', 'stage' => 8, 'sort_order' => 1,
            'rule' => ['all' => [
                ['field' => 'amount', 'operator' => '>', 'value' => 500],
                ['field' => 'country', 'operator' => '=', 'value' => 'UG'],
            ]]],
        ['step_key' => 'route_by_any', 'stage' => 9, 'sort_order' => 1,
            'rule' => ['any' => [
                ['field' => 'amount', 'operator' => '>', 'value' => 1000],
                ['field' => 'role', 'operator' => '=', 'value' => 'manager'],
            ]]],
    ]);
}

it('runs every rule-gated step when every rule matches', function () {
    ruleRoutingWorkflow();

    $run = engine()->start('rule-routing', [
        'amount' => 750, 'qualification' => 'CPA', 'role' => 'manager',
        'department' => 'finance', 'country' => 'UG', 'days' => 7,
    ]);

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);

    foreach (['route_by_amount', 'route_by_qualification', 'route_by_role', 'route_by_department', 'route_by_country', 'route_by_days', 'route_by_all', 'route_by_any'] as $key) {
        expect($run->logs()->where('step_key', $key)->where('status', 'completed')->exists())->toBeTrue();
        expect($run->logs()->where('step_key', $key)->where('status', 'skipped')->exists())->toBeFalse();
    }
});

it('skips every rule-gated step when no rule matches, and logs each skip', function () {
    ruleRoutingWorkflow();

    $run = engine()->start('rule-routing', [
        'amount' => 100, 'qualification' => 'MBA', 'role' => 'staff',
        'department' => 'hr', 'country' => 'KE', 'days' => 2,
    ]);

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);

    foreach (['route_by_amount', 'route_by_qualification', 'route_by_role', 'route_by_department', 'route_by_country', 'route_by_days', 'route_by_all', 'route_by_any'] as $key) {
        expect($run->logs()->where('step_key', $key)->where('status', 'skipped')->exists())->toBeTrue();
        expect($run->logs()->where('step_key', $key)->where('status', 'completed')->exists())->toBeFalse();
    }
});

it('runs only the steps whose rules match, when some match and some do not', function () {
    ruleRoutingWorkflow();

    $run = engine()->start('rule-routing', [
        'amount' => 750, 'qualification' => 'MBA', 'role' => 'manager',
        'department' => 'hr', 'country' => 'UG', 'days' => 2,
    ]);

    // Fetch the logs ONCE as a collection: calling ->where() several
    // times on the same query builder would ADD the conditions together
    // (step_key = A AND step_key = B can never match), so only the
    // first assertion could ever pass. A collection's where() returns a
    // new filtered collection each time, so this is safe to reuse.
    $logs = $run->fresh()->logs()->orderBy('id')->get();
    expect($logs->where('step_key', 'route_by_amount')->where('status', 'completed')->isNotEmpty())->toBeTrue();
    expect($logs->where('step_key', 'route_by_qualification')->where('status', 'skipped')->isNotEmpty())->toBeTrue();
    expect($logs->where('step_key', 'route_by_role')->where('status', 'completed')->isNotEmpty())->toBeTrue();
    expect($logs->where('step_key', 'route_by_department')->where('status', 'skipped')->isNotEmpty())->toBeTrue();
    expect($logs->where('step_key', 'route_by_country')->where('status', 'completed')->isNotEmpty())->toBeTrue();
    expect($logs->where('step_key', 'route_by_days')->where('status', 'skipped')->isNotEmpty())->toBeTrue();
    // 'all' group: amount matches AND country matches, so it runs.
    expect($logs->where('step_key', 'route_by_all')->where('status', 'completed')->isNotEmpty())->toBeTrue();
    // 'any' group: amount is not > 1000, but the role is manager, so it runs.
    expect($logs->where('step_key', 'route_by_any')->where('status', 'completed')->isNotEmpty())->toBeTrue();
});

it('skips an AND group when only one condition matches', function () {
    ruleRoutingWorkflow();

    $run = engine()->start('rule-routing', [
        'amount' => 750, 'qualification' => 'CPA', 'role' => 'manager',
        'department' => 'finance', 'country' => 'KE', 'days' => 7,
    ]);

    // amount > 500 matches, but country is KE, not UG: the AND fails.
    expect($run->fresh()->logs()->where('step_key', 'route_by_all')->where('status', 'skipped')->exists())->toBeTrue();
});

it('skips an OR group when no condition matches', function () {
    ruleRoutingWorkflow();

    $run = engine()->start('rule-routing', [
        'amount' => 100, 'qualification' => 'CPA', 'role' => 'staff',
        'department' => 'finance', 'country' => 'UG', 'days' => 7,
    ]);

    // amount is not > 1000 and the role is not manager: the OR fails.
    expect($run->fresh()->logs()->where('step_key', 'route_by_any')->where('status', 'skipped')->exists())->toBeTrue();
});
