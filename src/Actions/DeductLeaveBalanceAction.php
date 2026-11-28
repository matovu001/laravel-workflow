<?php

namespace Matrich\Workflow\Actions;

use Illuminate\Support\Facades\DB;
use Matrich\Workflow\Models\WorkflowRun;

/**
 * Leave example: deduct the requested days from the leave balance.
 *
 * IDEMPOTENT: the deduction is guarded by a flag on the run's subject
 * data, and it runs inside a transaction with a row lock on the run.
 * Running it twice — for example after a retry — deducts only once.
 * If a later step fails, compensate() puts the days back.
 */
class DeductLeaveBalanceAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        if ($run->subject_data['balance_deducted'] ?? false) {
            return ActionResult::ok('Balance already deducted — skipping (idempotent).');
        }

        $days = (int) ($run->subject_data['days'] ?? 0);

        DB::transaction(function () use ($run, $days) {
            $locked = WorkflowRun::whereKey($run->id)->lockForUpdate()->firstOrFail();
            $data = $locked->subject_data ?? [];
            $data['leave_balance'] = ((int) ($data['leave_balance'] ?? 0)) - $days;
            $data['balance_deducted'] = true;
            $locked->update(['subject_data' => $data]);
            $run->setRawAttributes($locked->getAttributes());
        });

        return ActionResult::ok("Deducted {$days} days from the leave balance.");
    }

    public function compensate(WorkflowRun $run, array $config): void
    {
        $days = (int) ($run->subject_data['days'] ?? 0);
        $data = $run->subject_data ?? [];
        $data['leave_balance'] = ((int) ($data['leave_balance'] ?? 0)) + $days;
        $data['balance_deducted'] = false;
        $run->update(['subject_data' => $data]);
    }
}
