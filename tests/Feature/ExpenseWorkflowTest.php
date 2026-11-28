<?php

namespace Matovu\Workflow\Tests\Feature;

use Matovu\Workflow\Models\WorkflowRun;
use Matovu\Workflow\Services\WorkflowEngine;
use Matovu\Workflow\Support\ExampleWorkflows;
use Matovu\Workflow\Tests\TestCase;

class ExpenseWorkflowTest extends TestCase
{
    /** @test */
    public function small_expense_skips_finance_and_completes_after_manager(): void
    {
        ExampleWorkflows::expenseApproval();
        $engine = app(WorkflowEngine::class);

        $run = $engine->start('expense-approval', ['amount' => 100, 'description' => 'Team lunch']);
        $engine->approve($run->fresh(), 'notify_manager', 2, 'approved');

        $this->assertSame(WorkflowRun::STATUS_COMPLETED, $run->fresh()->status);
        $this->assertTrue($run->fresh()->logs()->where('step_key', 'notify_finance')->where('status', 'skipped')->exists());
    }

    /** @test */
    public function large_expense_waits_for_finance_after_manager(): void
    {
        ExampleWorkflows::expenseApproval();
        $engine = app(WorkflowEngine::class);

        $run = $engine->start('expense-approval', ['amount' => 750, 'description' => 'Conference travel']);
        $engine->approve($run->fresh(), 'notify_manager', 2, 'approved');
        $this->assertSame(WorkflowRun::STATUS_WAITING_APPROVAL, $run->fresh()->status);

        $engine->approve($run->fresh(), 'notify_finance', 4, 'approved');
        $this->assertSame(WorkflowRun::STATUS_COMPLETED, $run->fresh()->status);
    }
}
