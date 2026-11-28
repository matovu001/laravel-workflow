<?php

namespace Matrich\Workflow\Tests\Support;

use Matrich\Workflow\Actions\Action;
use Matrich\Workflow\Actions\ActionResult;
use Matrich\Workflow\Models\WorkflowRun;

/**
 * Test-only Action: always fails. Used to prove that a failing step
 * compensates the steps that already ran (see CompensationTest).
 */
class FailingNotifyAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        return ActionResult::failed('Notification service is down.');
    }
}
