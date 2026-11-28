<?php

use Illuminate\Support\Facades\Route;
use Matrich\Workflow\Http\Controllers\ApprovalController;
use Matrich\Workflow\Http\Controllers\ExternalApprovalController;

/*
|--------------------------------------------------------------------------
| Workflow package routes
|--------------------------------------------------------------------------
| Loaded only when config/workflow.php 'load_routes' is true.
| External approval links are signed and need no login; internal
| approvals should be mounted behind your own auth middleware.
| See docs/approvals.md.
*/

Route::prefix(config('workflow.external_approval.route_prefix', 'workflow/external-approval'))
    ->name('workflow.external-approval.')
    ->group(function () {
        Route::get('/{token}', [ExternalApprovalController::class, 'show'])
            ->name('show')->middleware('signed');
        Route::post('/{token}', [ExternalApprovalController::class, 'decide'])
            ->name('decide')->middleware('signed');
    });

Route::prefix('workflow/runs')
    ->name('workflow.runs.')
    ->middleware('auth')
    ->group(function () {
        Route::post('/{run}/steps/{step}/approve', [ApprovalController::class, 'approve'])->name('approve');
        Route::post('/{run}/steps/{step}/reject', [ApprovalController::class, 'reject'])->name('reject');
    });
