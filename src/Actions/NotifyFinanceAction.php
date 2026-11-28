<?php

namespace Matovu\Workflow\Actions;

use Matovu\Workflow\Jobs\NotifyApproverJob;
use Matovu\Workflow\Models\WorkflowRun;

/** Expense example: notify Finance and pause for finance approval (only when the rule "amount > 500" matched). */
class NotifyFinanceAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        NotifyApproverJob::dispatch($run, 'notify_finance', $config);

        return ActionResult::waitingApproval('Finance approval requested.');
    }
}
