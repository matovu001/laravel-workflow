<?php

use Matrich\Workflow\Actions\ActionResult;

it('builds an ok result', function () {
    $result = ActionResult::ok('All good.', ['days' => 3]);

    expect($result->isOk())->toBeTrue();
    expect($result->isWaitingApproval())->toBeFalse();
    expect($result->isFailed())->toBeFalse();
    expect($result->status)->toBe('ok');
    expect($result->message)->toBe('All good.');
    expect($result->data)->toBe(['days' => 3]);
});

it('builds a waiting-for-approval result', function () {
    $result = ActionResult::waitingApproval('Manager approval requested.');

    expect($result->isWaitingApproval())->toBeTrue();
    expect($result->isOk())->toBeFalse();
    expect($result->isFailed())->toBeFalse();
    expect($result->status)->toBe('waiting_approval');
});

it('builds a failed result', function () {
    $result = ActionResult::failed('Insufficient leave balance.');

    expect($result->isFailed())->toBeTrue();
    expect($result->isOk())->toBeFalse();
    expect($result->isWaitingApproval())->toBeFalse();
    expect($result->status)->toBe('failed');
    expect($result->message)->toBe('Insufficient leave balance.');
});
