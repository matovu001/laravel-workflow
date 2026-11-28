<?php

use Matrich\Workflow\Models\ExternalApprovalToken;
use Matrich\Workflow\Models\WorkflowRun;

function tokenRun(): WorkflowRun
{
    $run = startMoney([
        'amount' => 1500, 'payee' => 'Supplier Ltd',
        'external_approver_email' => 'treasurer@example.com',
    ]);
    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    engine()->approve($run->fresh(), 'notify_finance', 4, 'approved');

    return $run->fresh();
}

it('generates a usable token with a 64-character random value', function () {
    $run = tokenRun();

    $token = ExternalApprovalToken::generate($run, 'notify_treasurer', 'treasurer@example.com', 72);

    expect($token->token)->toBeString();
    expect(strlen($token->token))->toBe(64);
    expect($token->approver_email)->toBe('treasurer@example.com');
    expect($token->isUsable())->toBeTrue();
    expect($token->isExpired())->toBeFalse();
});

it('expires a token after its time-to-live', function () {
    $run = tokenRun();

    $token = ExternalApprovalToken::generate($run, 'notify_treasurer', 'treasurer@example.com', 72);
    $token->update(['expires_at' => now()->subSecond()]);

    expect($token->fresh()->isExpired())->toBeTrue();
    expect($token->fresh()->isUsable())->toBeFalse();
});

it('marks a token unusable once it has been used', function () {
    $run = tokenRun();

    $token = ExternalApprovalToken::generate($run, 'notify_treasurer', 'treasurer@example.com', 72);
    $token->update(['used_at' => now()]);

    expect($token->fresh()->isUsable())->toBeFalse();
});

it('creates one token per external step run', function () {
    $run = tokenRun();

    // The treasurer Job already created one token when the workflow
    // reached that step.
    expect(ExternalApprovalToken::where('run_id', $run->id)->where('step_key', 'notify_treasurer')->count())->toBe(1);
});
