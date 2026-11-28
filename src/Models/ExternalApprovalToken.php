<?php

namespace Matrich\Workflow\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A one-use token for an external approver.
 *
 * The approver gets a signed link like
 * /workflow/external-approval/{token} — no login required. The token
 * expires (default 72 hours, see config/workflow.php) and is marked
 * used once a decision is recorded, so a link cannot be replayed.
 */
class ExternalApprovalToken extends Model
{
    protected $table = 'workflow_external_approval_tokens';

    protected $fillable = [
        'run_id', 'step_key', 'token', 'approver_email', 'expires_at', 'used_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public static function generate(WorkflowRun $run, string $stepKey, string $email, int $ttlHours): self
    {
        return static::create([
            'run_id' => $run->id,
            'step_key' => $stepKey,
            'token' => Str::random(64),
            'approver_email' => $email,
            'expires_at' => now()->addHours($ttlHours),
        ]);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && now()->greaterThan($this->expires_at);
    }

    public function isUsable(): bool
    {
        return $this->used_at === null && ! $this->isExpired();
    }
}
