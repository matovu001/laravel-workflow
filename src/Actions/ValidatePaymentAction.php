<?php

namespace Matrich\Workflow\Actions;

use Matrich\Workflow\Models\WorkflowRun;

/** Money-approval example: validate the payment details before any approval is requested. */
class ValidatePaymentAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        $amount = (float) ($run->subject_data['amount'] ?? 0);
        $payee = $run->subject_data['payee'] ?? null;

        if ($amount <= 0) {
            return ActionResult::failed('Payment amount must be greater than zero.');
        }

        if (empty($payee)) {
            return ActionResult::failed('Payment has no payee.');
        }

        return ActionResult::ok("Payment OK: {$amount} to {$payee}.");
    }
}
