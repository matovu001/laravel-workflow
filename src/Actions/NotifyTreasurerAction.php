<?php

namespace Matovu\Workflow\Actions;

use Matovu\Workflow\Jobs\SendExternalApprovalJob;
use Matovu\Workflow\Models\WorkflowRun;

/**
 * Money-approval example: the treasurer is EXTERNAL — they get a signed
 * email link, not a login. The Job creates the token and sends the email;
 * the run pauses until the link is used (or the token expires).
 */
class NotifyTreasurerAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        SendExternalApprovalJob::dispatch($run, 'notify_treasurer', $config);

        return ActionResult::waitingApproval('External treasurer approval requested.');
    }
}
