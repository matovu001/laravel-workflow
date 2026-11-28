<?php

use Illuminate\Support\Facades\URL;
use Matrich\Workflow\Exceptions\ApprovalException;
use Matrich\Workflow\Models\ExternalApprovalToken;
use Matrich\Workflow\Models\WorkflowRun;

/**
 * Starts a $1,500 money approval and drives it to the treasurer step,
 * where the external approval waits. Returns [$run, $token].
 */
function runWaitingForTreasurer(): array
{
    // $1,500: above the $1,000 external threshold.
    $run = startMoney([
        'amount' => 1500, 'payee' => 'Supplier Ltd',
        'external_approver_email' => 'treasurer@example.com',
    ]);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    engine()->approve($run->fresh(), 'notify_finance', 4, 'approved');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);

    // The treasurer step created a token (via the queued Job, run
    // synchronously in tests because the queue is 'sync').
    $token = ExternalApprovalToken::where('run_id', $run->id)->where('step_key', 'notify_treasurer')->first();
    expect($token)->not->toBeNull();
    expect($token->isUsable())->toBeTrue();

    return [$run, $token];
}

it('lets the external treasurer approve via token, and the link cannot be reused', function () {
    [$run, $token] = runWaitingForTreasurer();

    engine()->approveViaToken($token->token, 'approved');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect($run->subject_data['payment_released'])->toBeTrue();

    // Reusing the same link must fail: the token is single-use.
    expect(fn () => engine()->approveViaToken($token->token, 'approved'))
        ->toThrow(ApprovalException::class, 'expired or was already used');
});

it('rejects an expired token', function () {
    [$run, $token] = runWaitingForTreasurer();

    $token->update(['expires_at' => now()->subHour()]);
    expect($token->fresh()->isUsable())->toBeFalse();

    expect(fn () => engine()->approveViaToken($token->token, 'approved'))
        ->toThrow(ApprovalException::class, 'expired or was already used');
    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);
});

it('rejects an unknown token', function () {
    expect(fn () => engine()->approveViaToken('this-token-does-not-exist', 'approved'))
        ->toThrow(ApprovalException::class, 'Unknown approval token');
});

it('rejects a token that was already used, even for a different decision', function () {
    [$run, $token] = runWaitingForTreasurer();

    engine()->approveViaToken($token->token, 'approved');

    expect(fn () => engine()->approveViaToken($token->token, 'rejected'))
        ->toThrow(ApprovalException::class);
});

it('lets the treasurer reject via token, and the run is rejected', function () {
    [$run, $token] = runWaitingForTreasurer();

    engine()->approveViaToken($token->token, 'rejected', 'Not this supplier.');

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_REJECTED);
    expect($run->subject_data['payment_released'] ?? false)->toBeFalse();
});

it('shows the approval page over the signed link, with no login required', function () {
    [$run, $token] = runWaitingForTreasurer();

    // No actingAs(), no session: the signed link alone is the auth.
    $this->get(URL::signedRoute('workflow.external-approval.show', ['token' => $token->token]))
        ->assertOk()
        ->assertJsonFragment(['run_id' => $run->id, 'step' => 'notify_treasurer'])
        ->assertJsonFragment(['approver_email' => 'treasurer@example.com']);
});

it('records the approval when the signed link is used to decide', function () {
    [$run, $token] = runWaitingForTreasurer();

    $this->post(
        URL::signedRoute('workflow.external-approval.decide', ['token' => $token->token]),
        ['decision' => 'approved']
    )->assertOk()->assertJsonFragment(['decision' => 'approved', 'step' => 'notify_treasurer']);

    $run = $run->fresh();
    expect($run->status)->toBe(WorkflowRun::STATUS_COMPLETED);
    expect($run->subject_data['payment_released'])->toBeTrue();
});

it('refuses the approval page when the signature is missing or wrong', function () {
    [$run, $token] = runWaitingForTreasurer();

    // Plain URL, no signature at all: the 'signed' middleware says no.
    $this->get('/workflow/external-approval/'.$token->token)->assertForbidden();

    // A signed URL whose token was swapped after signing: the signature
    // no longer matches, so it is refused too. (A freshly signed URL
    // for another token would pass the signature check and then 404
    // in the controller instead — that is covered by the 404 test.)
    $signed = URL::signedRoute('workflow.external-approval.show', ['token' => $token->token]);
    $this->get(str_replace($token->token, 'another-token', $signed))->assertForbidden();
});

it('returns 410 for an expired link over HTTP', function () {
    [$run, $token] = runWaitingForTreasurer();

    $token->update(['expires_at' => now()->subHour()]);

    $this->get(URL::signedRoute('workflow.external-approval.show', ['token' => $token->token]))
        ->assertStatus(410)
        ->assertJsonFragment(['error' => 'This approval link has expired or was already used.']);
});

it('returns 404 for an unknown token over HTTP', function () {
    $this->get(URL::signedRoute('workflow.external-approval.show', ['token' => 'no-such-token']))
        ->assertNotFound();
});
