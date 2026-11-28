# Approvals — internal and external

A step that has `approvers` pauses the workflow. The engine creates one `workflow_approvals` row per approver and waits. The workflow resumes only when the step's approval strategy is satisfied (see [parallel-steps.md](parallel-steps.md)).

## Internal approvals

An internal approver is a user of your app. Define them by role (or by user id) on the step:

```php
'approvers' => ['type' => 'role', 'role' => 'manager'],
// or several approvers at once:
'approvers' => [
    ['type' => 'role', 'role' => 'manager'],
    ['type' => 'user', 'id' => 4],
],
```

Record a decision from your controller (or use the package routes — see below):

```php
use Matrich\Workflow\Services\WorkflowEngine;

$engine = app(WorkflowEngine::class);

// Approve:
$engine->approve($run, 'notify_manager', $managerId, 'approved', 'Looks good.');

// Reject:
$engine->reject($run, 'notify_manager', $managerId, 'Not this week.');
```

Decisions are **idempotent**: approving twice with the same decision returns the first decision and never double-counts. A rejection compensates the steps that already ran (in reverse) and marks the run `rejected`.

### Routes

Set `'load_routes' => true` in `config/workflow.php` to load the package routes, or mount them yourself behind your own auth middleware:

```php
Route::post('/runs/{run}/steps/{step}/approve', [ApprovalController::class, 'approve'])->middleware('auth');
Route::post('/runs/{run}/steps/{step}/reject', [ApprovalController::class, 'reject'])->middleware('auth');
```

## External approvals

An external approver has no account in your app. They get a **signed email link** instead:

```php
'approvers' => ['type' => 'external', 'email' => 'treasurer@example.com'],
```

When the step runs, `SendExternalApprovalJob` creates a one-use token (default: expires in 72 hours, see `config/workflow.php`) and sends the link, for example:

```
https://your-app.example/workflow/external-approval/{token}?signature=…
```

The approver opens it — no login — and chooses approve or reject. The engine records the decision through `WorkflowEngine::approveViaToken()` and resumes the workflow. The token is marked used, so the link cannot be replayed, and an expired link returns an error instead of a decision.

To send a real email, replace the `Log` call in `SendExternalApprovalJob` with your own `Mail` — or listen for the `ApprovalRequested` event (see [events.md](events.md)) and send the mail from your listener.

## Checking the state

```php
$run->approvals;                    // all decisions for this run
$run->status;                       // 'waiting_approval' while paused
$run->logs()->where('status', 'waiting_approval')->get(); // what it is waiting on
```
