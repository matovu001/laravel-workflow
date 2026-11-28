<?php

namespace Matrich\Workflow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One approval decision for one step of one run.
 *
 * - approver_type: 'user' (internal) or 'external'.
 * - approver_id / approver_email: who decided.
 * - decision: 'approved' | 'rejected' | null (still waiting).
 * - decided_at: when. A decision is idempotent: deciding twice with
 *   the same decision returns the first decision, it never double-counts.
 * Parallel steps collect one row per approver; the engine counts them
 * against the step's approval_strategy (all / any / majority).
 */
class WorkflowApproval extends Model
{
    protected $table = 'workflow_approvals';

    protected $fillable = [
        'run_id', 'step_key', 'stage', 'approver_type', 'approver_id',
        'approver_email', 'decision', 'comment', 'decided_at',
    ];

    protected $casts = ['decided_at' => 'datetime'];

    public function run(): BelongsTo
    {
        return $this->belongsTo(WorkflowRun::class, 'run_id');
    }

    public function isDecided(): bool
    {
        return $this->decision !== null;
    }
}
