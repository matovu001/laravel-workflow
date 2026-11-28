<?php

namespace Matovu\Workflow\Actions;

use Matovu\Workflow\Jobs\NotifyApproverJob;
use Matovu\Workflow\Models\WorkflowRun;

/** Leave example: tell the employee their leave is approved (queued notification). */
class NotifyEmployeeAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        NotifyApproverJob::dispatch($run, 'notify_employee', $config);

        return ActionResult::ok('Employee notified.');
    }
}
