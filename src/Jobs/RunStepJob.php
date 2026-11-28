<?php

namespace Matrich\Workflow\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Services\WorkflowEngine;

/**
 * Runs (or resumes) a workflow in the background.
 *
 * Use this for long-running workflows instead of running them inline
 * in a web request: dispatch it from your controller after start().
 * Retries 3 times with backoff (config/workflow.php); after the last
 * failure the engine marks the run failed and compensates it.
 */
class RunStepJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public WorkflowRun $run)
    {
        $this->onQueue(config('workflow.queue'));
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return config('workflow.job_backoff', [10, 30, 60]);
    }

    public function handle(WorkflowEngine $engine): void
    {
        $engine->run($this->run->fresh());
    }
}
