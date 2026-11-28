<?php

namespace Matrich\Workflow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The audit log: one row per step execution (and per skip, approval
 * and compensation). Written after every step, so a crashed or queued
 * run can always resume from its last checkpoint.
 */
class WorkflowRunLog extends Model
{
    protected $table = 'workflow_run_logs';

    protected $fillable = [
        'run_id', 'step_key', 'stage', 'status', 'message', 'payload',
    ];

    protected $casts = ['payload' => 'array'];

    public function run(): BelongsTo
    {
        return $this->belongsTo(WorkflowRun::class, 'run_id');
    }
}
