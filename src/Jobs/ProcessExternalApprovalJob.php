<?php

namespace Matrich\Workflow\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Services\WorkflowEngine;

/** Records an external approver's decision in the background (after the signed link is used). */
class ProcessExternalApprovalJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public WorkflowRun $run,
        public string $stepKey,
        public string $decision,
        public ?string $comment = null,
    ) {
        $this->onQueue(config('workflow.queue'));
    }

    public function backoff(): array
    {
        return config('workflow.job_backoff', [10, 30, 60]);
    }

    public function handle(WorkflowEngine $engine): void
    {
        $engine->approveExternal($this->run->fresh(), $this->stepKey, $this->decision, $this->comment);
    }
}
