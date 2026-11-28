<?php

namespace Matrich\Workflow\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Matrich\Workflow\Models\WorkflowRun;

/**
 * Notifies an approver (internal) about a pending approval.
 *
 * This is a Job, not inline code, because sending mail / calling an
 * external system is slow and can fail — the queue retries it.
 * Replace the Log call with your own notification (Mail, Notification,
 * Slack, ...) in your app, or listen for ApprovalRequested instead.
 */
class NotifyApproverJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public WorkflowRun $run,
        public string $stepKey,
        public array $config = [],
    ) {
        $this->onQueue(config('workflow.queue'));
    }

    public function backoff(): array
    {
        return config('workflow.job_backoff', [10, 30, 60]);
    }

    public function handle(): void
    {
        Log::info('Workflow approval requested', [
            'run_id' => $this->run->id,
            'definition' => $this->run->definition_slug,
            'step' => $this->stepKey,
            'subject' => $this->run->subject_data,
        ]);
    }
}
