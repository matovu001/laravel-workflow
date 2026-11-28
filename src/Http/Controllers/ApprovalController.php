<?php

namespace Matrich\Workflow\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Services\WorkflowEngine;

/**
 * Internal approvals: the approver is a logged-in user of your app.
 * Mount these routes behind your own auth middleware (see routes/workflow.php).
 */
class ApprovalController extends Controller
{
    public function approve(Request $request, WorkflowRun $run, string $step, WorkflowEngine $engine)
    {
        $approval = $engine->approve($run, $step, $request->user()->getKey(), 'approved', $request->string('comment'));

        return response()->json(['decision' => $approval->decision, 'step' => $step]);
    }

    public function reject(Request $request, WorkflowRun $run, string $step, WorkflowEngine $engine)
    {
        $approval = $engine->reject($run, $step, $request->user()->getKey(), $request->string('comment'));

        return response()->json(['decision' => $approval->decision, 'step' => $step]);
    }
}
