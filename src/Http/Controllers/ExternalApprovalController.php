<?php

namespace Matrich\Workflow\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Matrich\Workflow\Exceptions\ApprovalException;
use Matrich\Workflow\Models\ExternalApprovalToken;
use Matrich\Workflow\Services\WorkflowEngine;

/**
 * External approvals: no login required.
 *
 * GET  /workflow/external-approval/{token}        — show the decision page
 * POST /workflow/external-approval/{token}        — record approve / reject
 *
 * The token is random, expires, and is single-use. The signed URL adds
 * a second check (it cannot be forged without the app key).
 * Your app should return a Blade view here; the package ships a plain
 * JSON response so it works out of the box and is easy to replace.
 */
class ExternalApprovalController extends Controller
{
    public function show(Request $request, string $token)
    {
        $record = ExternalApprovalToken::where('token', $token)->firstOrFail();

        if (! $record->isUsable()) {
            return response()->json(['error' => 'This approval link has expired or was already used.'], 410);
        }

        return response()->json([
            'run_id' => $record->run_id,
            'step' => $record->step_key,
            'approver_email' => $record->approver_email,
            'expires_at' => $record->expires_at,
        ]);
    }

    public function decide(Request $request, string $token, WorkflowEngine $engine)
    {
        $request->validate(['decision' => 'required|in:approved,rejected']);

        try {
            $approval = $engine->approveViaToken($token, $request->string('decision'), $request->string('comment'));
        } catch (ApprovalException $e) {
            return response()->json(['error' => $e->getMessage()], 410);
        }

        // approveViaToken() already recorded the decision (idempotently)
        // and resumed the workflow if the approval strategy was met.
        return response()->json(['decision' => $approval->decision, 'step' => $approval->step_key]);
    }
}
