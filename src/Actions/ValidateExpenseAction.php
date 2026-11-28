<?php

namespace Matrich\Workflow\Actions;

use Matrich\Workflow\Models\WorkflowRun;

/** Expense example: fail the run if the amount is missing or not positive. */
class ValidateExpenseAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        $amount = (float) ($run->subject_data['amount'] ?? 0);

        if ($amount <= 0) {
            return ActionResult::failed('Expense amount must be greater than zero.');
        }

        return ActionResult::ok("Expense amount OK: {$amount}.");
    }
}
