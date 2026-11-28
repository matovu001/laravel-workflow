<?php

namespace Matrich\Workflow\Actions;

use Illuminate\Support\Facades\DB;
use Matrich\Workflow\Models\WorkflowRun;

/** Money-approval example: release the payment. Idempotent — a second run does nothing. */
class ReleasePaymentAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        if ($run->subject_data['payment_released'] ?? false) {
            return ActionResult::ok('Payment already released — skipping (idempotent).');
        }

        DB::transaction(function () use ($run) {
            $locked = WorkflowRun::whereKey($run->id)->lockForUpdate()->firstOrFail();
            $data = $locked->subject_data ?? [];
            $data['payment_released'] = true;
            $locked->update(['subject_data' => $data]);
            $run->setRawAttributes($locked->getAttributes());
        });

        return ActionResult::ok('Payment released.');
    }

    public function compensate(WorkflowRun $run, array $config): void
    {
        $data = $run->subject_data ?? [];
        $data['payment_released'] = false;
        $run->update(['subject_data' => $data]);
    }
}
