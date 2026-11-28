<?php

namespace Matrich\Workflow\Tests\Support;

use Matrich\Workflow\Actions\Action;
use Matrich\Workflow\Actions\ActionResult;
use Matrich\Workflow\Models\WorkflowRun;

/**
 * Test-only Action: marks the run so the test can see that a custom,
 * runtime-registered step actually ran (see StepRegistryTest).
 */
class CustomStepAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        $data = $run->subject_data ?? [];
        $data['custom_ran'] = true;
        $run->update(['subject_data' => $data]);

        return ActionResult::ok('Custom step ran.');
    }
}
