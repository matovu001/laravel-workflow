<?php

namespace Matrich\Workflow\Tests\Feature;

use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Services\WorkflowEngine;
use Matrich\Workflow\Support\ExampleWorkflows;
use Matrich\Workflow\Tests\TestCase;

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
