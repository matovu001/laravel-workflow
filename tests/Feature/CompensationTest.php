<?php

namespace Matrich\Workflow\Tests\Feature;

use Matrich\Workflow\Actions\Action;
use Matrich\Workflow\Actions\ActionResult;
use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Services\WorkflowEngine;
use Matrich\Workflow\Support\ExampleWorkflows;
use Matrich\Workflow\Tests\TestCase;

class CompensationTest extends TestCase
{
    /** @test */
    public function a_failing_step_after_deduction_compensates_in_reverse(): void
    {
        ExampleWorkflows::leaveApproval();
        $engine = app(WorkflowEngine::class);

        // Make the final notification fail, after the balance was deducted.
        app(\Matrich\Workflow\Services\StepRegistry::class)->register('notify_employee', FailingNotifyAction::class);

        $run = $engine->start('leave-approval', ['employee_id' => 1, 'days' => 3, 'leave_balance' => 20]);
        $engine->approve($run->fresh(), 'notify_manager', 2, 'approved');

        $run = $run->fresh();
        $this->assertSame(WorkflowRun::STATUS_COMPENSATED, $run->status);
        $this->assertSame(20, $run->subject_data['leave_balance']); // days put back
        $this->assertFalse($run->subject_data['balance_deducted']);
        $this->assertTrue($run->logs()->where('status', 'compensated')->exists());
    }
}

class FailingNotifyAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        return ActionResult::failed('Notification service is down.');
    }
}
