<?php

namespace Matrich\Workflow\Tests\Feature;

use Matrich\Workflow\Models\ExternalApprovalToken;
use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Services\WorkflowEngine;
use Matrich\Workflow\Support\ExampleWorkflows;
use Matrich\Workflow\Tests\TestCase;

class ExternalApprovalTest extends TestCase
{
    /** @test */
    public function external_treasurer_approves_via_token_and_the_link_cannot_be_reused(): void
    {
        ExampleWorkflows::moneyApproval();
        $engine = app(WorkflowEngine::class);

        // $1,500: above the $1,000 external threshold.
        $run = $engine->start('money-approval', ['amount' => 1500, 'payee' => 'Supplier Ltd', 'external_approver_email' => 'treasurer@example.com']);
        $engine->approve($run->fresh(), 'notify_manager', 2, 'approved');
        $engine->approve($run->fresh(), 'notify_finance', 4, 'approved');

        // The treasurer step created a token (via the queued Job, run synchronously in tests).
        $token = ExternalApprovalToken::where('run_id', $run->id)->where('step_key', 'notify_treasurer')->first();
        $this->assertNotNull($token);
        $this->assertTrue($token->isUsable());

        $engine->approveViaToken($token->token, 'approved');

        $this->assertSame(WorkflowRun::STATUS_COMPLETED, $run->fresh()->status);
        $this->assertTrue($run->fresh()->subject_data['payment_released']);

        // Reusing the same link must fail.
        $this->expectException(\Matrich\Workflow\Exceptions\ApprovalException::class);
        $engine->approveViaToken($token->token, 'approved');
    }
}
