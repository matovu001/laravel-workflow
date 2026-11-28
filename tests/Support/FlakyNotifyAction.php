<?php

namespace Matrich\Workflow\Tests\Support;

use Matrich\Workflow\Actions\Action;
use Matrich\Workflow\Actions\ActionResult;
use Matrich\Workflow\Models\WorkflowRun;

/**
 * Test-only Action: fails on its first attempt, then succeeds.
 * Used to prove retry() (see RetryTest). The counter is static so
 * the test can reset it in beforeEach().
 */
class FlakyNotifyAction extends Action
{
    public static int $attempts = 0;

    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        self::$attempts++;

        if (self::$attempts === 1) {
            return ActionResult::failed('Notification service is down (attempt 1).');
        }

        return ActionResult::ok('Employee notified on attempt '.self::$attempts.'.');
    }
}
