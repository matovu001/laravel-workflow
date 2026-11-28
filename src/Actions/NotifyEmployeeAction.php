<?php

namespace Matrich\Workflow\Actions;

use Matrich\Workflow\Jobs\NotifyApproverJob;
use Matrich\Workflow\Models\WorkflowRun;

/** Leave example: tell the employee their leave is approved (queued notification). */
class NotifyEmployeeAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        NotifyApproverJob::dispatch($run, 'notify_employee', $config);

        return ActionResult::ok('Employee notified.');
    }
}
