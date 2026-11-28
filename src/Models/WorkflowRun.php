<?php

namespace Matrich\Workflow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One running (or finished) instance of a workflow.
 *
 * - subject_type / subject_id: the thing the workflow is about
 *   (a LeaveRequest, an Expense, a Payment — any Eloquent model).
 * - subject_data: a snapshot of the subject's fields at start time.
 *   Rules are evaluated against this data, so a step can route on
 *   amount, days, qualification, role, department, country, ...
 * - definition_version: the version this run started with.
 * - status: pending | running | waiting_approval | completed |
 *   failed | rejected | compensated | cancelled
 * - current_stage: the stage the run is waiting in (null when done).
 */
class WorkflowRun extends Model
{
    protected $table = 'workflow_runs';

    public const STATUS_PENDING = 'pending';
    public const STATUS_RUNNING = 'running';
    public const STATUS_WAITING_APPROVAL = 'waiting_approval';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_COMPENSATED = 'compensated';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'definition_id', 'definition_slug', 'definition_version',
        'subject_type', 'subject_id', 'subject_data', 'status',
        'current_stage', 'started_by',
    ];

    protected $casts = [
        'subject_data' => 'array',
    ];

    public function logs(): HasMany
    {
        return $this->hasMany(WorkflowRunLog::class, 'run_id')->orderBy('id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(WorkflowApproval::class, 'run_id')->orderBy('id');
    }

    public function definition()
    {
        return $this->belongsTo(WorkflowDefinition::class, 'definition_id');
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [
            self::STATUS_COMPLETED, self::STATUS_FAILED, self::STATUS_REJECTED,
            self::STATUS_COMPENSATED, self::STATUS_CANCELLED,
        ], true);
    }
}
