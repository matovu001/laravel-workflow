<?php

use Illuminate\Support\Facades\Route;
use Matrich\Workflow\Http\Controllers\WorkflowDefinitionUiController;

/*
|--------------------------------------------------------------------------
| Workflow Builder UI routes
|--------------------------------------------------------------------------
| Loaded only when config/workflow.php 'ui.enabled' is true.
| The path and middleware come from that config, so the host app decides
| where the UI lives and who may reach it.
*/

// Implicit route model binding ({definition}) is performed by the
// SubstituteBindings middleware, which normally arrives via the host
// app's 'web' group. Add it explicitly: if a host configures the UI
// middleware without 'web', binding silently stops and the controller
// receives an EMPTY WorkflowDefinition (update then fails its unique
// check, toggle/duplicate/delete act on nothing). Listing it here is
// harmless when 'web' is present — already-bound models are skipped.
$uiMiddleware = array_merge(
    (array) config('workflow.ui.middleware', ['web', 'auth']),
    [\Illuminate\Routing\Middleware\SubstituteBindings::class],
);

Route::prefix(config('workflow.ui.path', 'workflow-ui'))
    ->middleware($uiMiddleware)
    ->name('workflow.ui.')
    ->group(function () {
        Route::get('/', [WorkflowDefinitionUiController::class, 'index'])->name('index');
        Route::get('/create', [WorkflowDefinitionUiController::class, 'create'])->name('create');
        Route::post('/', [WorkflowDefinitionUiController::class, 'store'])->name('store');
        Route::get('/{definition}/edit', [WorkflowDefinitionUiController::class, 'edit'])->name('edit');
        Route::put('/{definition}', [WorkflowDefinitionUiController::class, 'update'])->name('update');
        Route::delete('/{definition}', [WorkflowDefinitionUiController::class, 'destroy'])->name('destroy');
        Route::post('/{definition}/toggle', [WorkflowDefinitionUiController::class, 'toggle'])->name('toggle');
        Route::post('/{definition}/duplicate', [WorkflowDefinitionUiController::class, 'duplicate'])->name('duplicate');
    });
