# Actions and Jobs

## The Action pattern

Every step is one Action class. An Action is invokable, has one responsibility, and returns an `ActionResult`:

```php
<?php

namespace App\Workflows\Actions;

use Matrich\Workflow\Actions\Action;
use Matrich\Workflow\Actions\ActionResult;
use Matrich\Workflow\Models\WorkflowRun;

class ValidateLeaveBalanceAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        $days = (int) ($run->subject_data['days'] ?? 0);
        $balance = (int) ($run->subject_data['leave_balance'] ?? 0);

        if ($balance < $days) {
            return ActionResult::failed("Insufficient leave balance.");
        }

        return ActionResult::ok("Balance OK.");
    }
}
```

The three results:

| Result | Meaning |
|---|---|
| `ActionResult::ok('…')` | Step done, move on |
| `ActionResult::waitingApproval('…')` | Step done for now; the workflow pauses for an approval |
| `ActionResult::failed('reason')` | Step failed; the engine compensates and marks the run failed |

Throwing an exception inside `handle()` also fails the step.

### Adding a new step — three steps, never an engine edit

1. Write the Action class (as above).
2. Register it — in `config/workflow.php` under `steps`, or at runtime:
   ```php
   app(\Matrich\Workflow\Services\StepRegistry::class)
       ->register('my_step', MyAction::class);
   ```
3. Add a `workflow_definition_steps` row with `step_key = 'my_step'`.

### Compensation

If your Action changes something that must be undone when a later step fails, override `compensate()` and set `compensates` on the step row:

```php
public function compensate(WorkflowRun $run, array $config): void
{
    // Put the days back.
}
```

The engine calls compensations in **reverse order** of the steps that ran.

### Idempotency

A step that changes data must be safe to run twice — a retry, or a Job that is redelivered, must not double-charge, double-deduct or double-send. The pattern used by `DeductLeaveBalanceAction`:

1. Check a flag first (`balance_deducted` on the run's subject data). If it is set, return `ok` immediately.
2. Do the change inside a database transaction, with a row lock (`lockForUpdate()`).
3. Set the flag in the same transaction.

## Jobs — long-running work

Slow work never runs inline in the engine. It runs as a queued Job:

| Job | What it does |
|---|---|
| `RunStepJob` | Runs / resumes a workflow in the background |
| `NotifyApproverJob` | Notifies an internal approver (mail, Slack, …) |
| `SendExternalApprovalJob` | Creates the external token and sends the signed link |
| `ProcessExternalApprovalJob` | Records an external decision in the background |

Jobs retry 3 times with backoff `[10, 30, 60]` seconds (see `config/workflow.php`). After the last failure, the engine marks the run failed and compensates it.

Start a workflow in the background instead of inline:

```php
$engine->startAsync('leave-approval', $subject);
```

Or dispatch the Job yourself:

```php
use Matrich\Workflow\Jobs\RunStepJob;

RunStepJob::dispatch($run);
```

An Action that should always run as a Job can say so:

```php
public function shouldQueue(): bool
{
    return true;
}
```
