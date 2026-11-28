<?php

namespace Matrich\Workflow\Actions;

use Matrich\Workflow\Models\WorkflowRun;

/** Leave example: fail the run if the employee does not have enough leave days left. */
class ValidateLeaveBalanceAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        $days = (int) ($run->subject_data['days'] ?? 0);
        $balance = (int) ($run->subject_data['leave_balance'] ?? 0);

        if ($days <= 0) {
            return ActionResult::failed('Leave request has no days.');
        }

        if ($balance < $days) {
            return ActionResult::failed("Insufficient leave balance: {$balance} days left, {$days} requested.");
        }

        return ActionResult::ok("Balance OK: {$balance} days left, {$days} requested.");
    }
}
