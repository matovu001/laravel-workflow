<?php

namespace Matrich\Workflow\Tests\Feature;

use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Services\WorkflowEngine;
use Matrich\Workflow\Support\ExampleWorkflows;
use Matrich\Workflow\Tests\TestCase;

class LeaveWorkflowTest extends TestCase
{
    /** @test */
    public function three_day_leave_completes_after_manager_approval_without_hr(): void
    {
        ExampleWorkflows::leaveApproval();
        $engine = app(WorkflowEngine::class);

        $run = $engine->start('leave-approval', [
            'employee_id' => 1, 'days' => 3, 'leave_balance' => 20,
        ]);

        $this->assertSame(WorkflowRun::STATUS_WAITING_APPROVAL, $run->status);
        // HR step was skipped: days (3) is not > 5.
        $this->assertTrue($run->logs()->where('step_key', 'notify_hr')->where('status', 'skipped')->exists());

        $engine->approve($run->fresh(), 'notify_manager', 2, 'approved');

        $run = $run->fresh();
        $this->assertSame(WorkflowRun::STATUS_COMPLETED, $run->status);
        $this->assertSame(17, $run->subject_data['leave_balance']); // 20 - 3
        $this->assertTrue($run->subject_data['balance_deducted']);
    }

    /** @test */
    public function seven_day_leave_waits_for_hr_after_manager_approval(): void
    {
        ExampleWorkflows::leaveApproval();
        $engine = app(WorkflowEngine::class);

        $run = $engine->start('leave-approval', [
            'employee_id' => 1, 'days' => 7, 'leave_balance' => 20,
        ]);

        $engine->approve($run->fresh(), 'notify_manager', 2, 'approved');
        $this->assertSame(WorkflowRun::STATUS_WAITING_APPROVAL, $run->fresh()->status);

        $engine->approve($run->fresh(), 'notify_hr', 3, 'approved');
        $this->assertSame(WorkflowRun::STATUS_COMPLETED, $run->fresh()->status);
        $this->assertSame(13, $run->fresh()->subject_data['leave_balance']);
    }

    /** @test */
    public function leave_with_insufficient_balance_fails(): void
    {
        ExampleWorkflows::leaveApproval();
        $engine = app(WorkflowEngine::class);

        $run = $engine->start('leave-approval', [
            'employee_id' => 1, 'days' => 10, 'leave_balance' => 2,
        ]);

        $this->assertSame(WorkflowRun::STATUS_FAILED, $run->fresh()->status);
    }

    /** @test */
    public function manager_rejection_rejects_the_run(): void
    {
        ExampleWorkflows::leaveApproval();
        $engine = app(WorkflowEngine::class);

        $run = $engine->start('leave-approval', [
            'employee_id' => 1, 'days' => 3, 'leave_balance' => 20,
        ]);

        $engine->reject($run->fresh(), 'notify_manager', 2, 'Not this week.');

        $this->assertSame(WorkflowRun::STATUS_REJECTED, $run->fresh()->status);
        $this->assertSame(20, $run->fresh()->subject_data['leave_balance']); // nothing deducted
    }

    /** @test */
    public function approving_twice_is_idempotent(): void
    {
        ExampleWorkflows::leaveApproval();
        $engine = app(WorkflowEngine::class);

        $run = $engine->start('leave-approval', [
            'employee_id' => 1, 'days' => 3, 'leave_balance' => 20,
        ]);

        $first = $engine->approve($run->fresh(), 'notify_manager', 2, 'approved');
        $second = $engine->approve($run->fresh(), 'notify_manager', 2, 'approved');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $run->fresh()->approvals()->where('step_key', 'notify_manager')->count());
        $this->assertSame(17, $run->fresh()->subject_data['leave_balance']); // deducted exactly once
    }
}
