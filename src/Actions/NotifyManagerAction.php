<?php

namespace Matrich\Workflow\Actions;

use Matrich\Workflow\Jobs\NotifyApproverJob;
use Matrich\Workflow\Models\WorkflowRun;

/**
 * Leave example: notify the manager and pause for their approval.
 * The notification itself is a queued Job (long-running work never
 * blocks the engine). The engine pauses the run at this step until
 * the manager approves or rejects.
 */
class NotifyManagerAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        NotifyApproverJob::dispatch($run, 'notify_manager', $config);

        return ActionResult::waitingApproval('Manager approval requested.');
    }
}
