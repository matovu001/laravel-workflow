<?php

namespace Matovu\Workflow\Tests\Feature;

use Matovu\Workflow\Models\WorkflowRun;
use Matovu\Workflow\Services\WorkflowEngine;
use Matovu\Workflow\Support\ExampleWorkflows;
use Matovu\Workflow\Tests\TestCase;

class ParallelApprovalTest extends TestCase
{
    /** @test */
    public function parallel_all_strategy_waits_for_both_approvers(): void
    {
        ExampleWorkflows::moneyApproval();
        $engine = app(WorkflowEngine::class);

        // $500: below the $1,000 external threshold, so no treasurer step.
        $run = $engine->start('money-approval', ['amount' => 500, 'payee' => 'Supplier Ltd']);
        $this->assertSame(WorkflowRun::STATUS_WAITING_APPROVAL, $run->status);

        $engine->approve($run->fresh(), 'notify_manager', 2, 'approved');
        // Finance has not approved yet: still waiting.
        $this->assertSame(WorkflowRun::STATUS_WAITING_APPROVAL, $run->fresh()->status);

        $engine->approve($run->fresh(), 'notify_finance', 4, 'approved');
        $run = $run->fresh();
        $this->assertSame(WorkflowRun::STATUS_COMPLETED, $run->status);
        $this->assertTrue($run->subject_data['payment_released']);
    }

    /** @test */
    public function any_strategy_completes_after_one_approval(): void
    {
        ExampleWorkflows::moneyApproval();
        $engine = app(WorkflowEngine::class);

        // Switch the parallel group to 'any' for this run's definition.
        $run = $engine->start('money-approval', ['amount' => 500, 'payee' => 'Supplier Ltd']);
        $run->definition->steps()->where('stage', 2)->update(['approval_strategy' => 'any']);

        $engine->approve($run->fresh(), 'notify_manager', 2, 'approved');
        $this->assertSame(WorkflowRun::STATUS_COMPLETED, $run->fresh()->status);
    }
}
