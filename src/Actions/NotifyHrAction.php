<?php

namespace Matovu\Workflow\Actions;

use Matovu\Workflow\Jobs\NotifyApproverJob;
use Matovu\Workflow\Models\WorkflowRun;

/** Leave example: notify HR (only runs when the rule "days > 5" matched) and pause for HR approval. */
class NotifyHrAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        NotifyApproverJob::dispatch($run, 'notify_hr', $config);

        return ActionResult::waitingApproval('HR approval requested.');
    }
}
