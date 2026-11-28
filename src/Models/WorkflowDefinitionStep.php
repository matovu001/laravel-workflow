<?php

namespace Matrich\Workflow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One step inside a workflow definition.
 *
 * - step_key: the key the StepRegistry maps to an Action class.
 * - stage / sort_order: the order steps run in (stage groups steps;
 *   steps in the same stage run in sort_order).
 * - parallel_group: steps that share a group run in parallel and the
 *   workflow waits for them according to approval_strategy.
 * - approval_strategy: 'all' | 'any' | 'majority' (parallel approvals).
 * - approvers: e.g. ['type' => 'role', 'role' => 'manager'] or
 *   ['type' => 'external', 'email' => 'auditor@example.com'].
 * - rule: a condition on the subject's fields (see Rules\ConditionEvaluator).
 *   The step only runs when the rule matches; otherwise it is skipped.
 * - config: step-specific settings (thresholds, messages, timeouts).
 * - compensates: the step_key of the Action that undoes this step.
 */
class WorkflowDefinitionStep extends Model
{
    protected $table = 'workflow_definition_steps';

    protected $fillable = [
        'definition_id', 'step_key', 'step_class', 'stage', 'sort_order',
        'parallel_group', 'approval_strategy', 'approvers', 'rule',
        'config', 'is_active', 'compensates',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'approvers' => 'array',
        'rule' => 'array',
        'config' => 'array',
    ];

    public function definition(): BelongsTo
    {
        return $this->belongsTo(WorkflowDefinition::class, 'definition_id');
    }

    /** Does this step need an approval pause? */
    public function requiresApproval(): bool
    {
        return ! empty($this->approvers);
    }

    /** Is this step part of a parallel group? */
    public function isParallel(): bool
    {
        return $this->parallel_group !== null && $this->parallel_group !== '';
    }
}
