# Testing

The package is tested with **[Pest](https://pestphp.com/)** — the tests read
like sentences: `it('completes a 3-day leave after manager approval', ...)`.
Every test uses `it('...')` and `expect(...)->toBe(...)`; there are no
PHPUnit test methods anywhere in the suite.

## Run the package tests

On your own machine (PHP is not installed on the machine this package was written on):

```bash
composer install
vendor/bin/pest
```

Or the shortcut:

```bash
composer test
```

The tests use Orchestra Testbench with an in-memory SQLite database, and the
queue set to `sync` so Jobs run immediately — except in the tests that fake
the queue on purpose, to prove a Job was dispatched.

Useful options:

```bash
vendor/bin/pest --filter="leave"        # only tests with "leave" in the name
vendor/bin/pest tests/Feature/LeaveWorkflowTest.php
vendor/bin/pest --coverage              # needs pcov or xdebug installed
```

## What is covered

| File | What it proves |
|---|---|
| `LeaveWorkflowTest` | 3-day leave completes after the manager; HR skipped; balance deducted once. 7-day leave waits for HR. 5 days skips HR, 6 days needs HR. Insufficient balance and zero days fail. Manager rejection rejects the run. Approving twice is idempotent. |
| `ExpenseWorkflowTest` | $100 skips finance; $750 waits for finance. $500 skips finance, $501 needs it. Zero amount fails validation. |
| `MoneyWorkflowTest` | $500 completes after manager + finance, treasurer skipped. $1,000 skips the treasurer. No amount / no payee fails. |
| `ParallelApprovalTest` | `all` waits for both approvers; `any` completes after one; `majority` completes after 2 of 3; `all` with 3 approvers waits for all 3. One rejection in a parallel group rejects the run. |
| `ExternalApprovalTest` | Treasurer approves via token; the link cannot be reused; expired and unknown tokens are rejected; rejection via token rejects the run. The signed link works with no login; a missing or tampered signature is refused (403); an expired link returns 410; an unknown token returns 404. |
| `CompensationTest` | A failing step after deduction compensates in reverse and puts the days back; a released payment is un-released when a later step fails; compensation order is last-completed-first; a rejection before any side effect compensates nothing. |
| `RetryTest` | Jobs retry 3 times with backoff 10/30/60. A step that fails once succeeds on retry and the run completes. A step that keeps failing marks the run failed. Retry refuses a run that is not failed. A retried run that fails again does not compensate the same step twice. |
| `ApprovalTest` | Any user holding the role can approve a role-based step, and the row is claimed by them; decision, comment and time are recorded. Approving a step you were never asked about throws. An invalid decision throws. A second user cannot overturn the first decision. |
| `AuditLogTest` | A log row after every step, in order (start → steps → complete); skipped steps are logged with the reason; approvals, rejections, failures and compensations are all logged. |
| `EventsTest` | `WorkflowStarted`, `StepCompleted`, `ApprovalRequested`, `Approved`, `WorkflowCompleted`, `WorkflowFailed`, `Rejected` and `Compensated` are fired at the right moments. |
| `WorkflowVersioningTest` | A run snapshots the definition version it started with; changing the version later does not rewrite a running workflow; inactive or missing definitions throw. |
| `EngineTest` | Config defaults load; `startAsync()` queues a `RunStepJob`; a queued `RunStepJob` resumes a waiting run from its checkpoint; deduct and release are idempotent; the notification, external-approval and decision Jobs do their jobs. |
| `RuleEngineTest` | Steps gated by amount, days, qualification, role, department and country run or skip exactly as their rules say; AND groups need every condition; OR groups need one. |
| `ConditionEvaluatorTest` | Every operator (`=`, `!=`, `>`, `>=`, `<`, `<=`, `in`, `not_in`, `contains` on strings and arrays), missing fields, null/empty rules, AND/OR groups, nested groups, and clear errors for a missing field or unknown operator. |
| `StepRegistryTest` | Registered Actions resolve; unknown keys throw `StepNotFoundException`; the config steps are registered; a custom Action registered at runtime actually runs. |
| `ActionResultTest` | `ok` / `waitingApproval` / `failed` results and their `isOk()` / `isWaitingApproval()` / `isFailed()` checks. |
| `ExternalApprovalTokenTest` | Token generation, 64-character random value, expiry, single use, one token per external step. |
| `ModelsTest` | Which run statuses count as finished; finding the active definition; step approval/parallel flags; approval decided state. |

## How the tests are organised

- `tests/Pest.php` — the Pest bootstrap. It binds every test file to the
  package `TestCase` and defines small helpers (`startLeave()`,
  `startExpense()`, `startMoney()`, `makeWorkflow()`, `engine()`), so a
  test reads like the story it proves.
- `tests/TestCase.php` — Testbench, in-memory SQLite, package migrations,
  queue `sync`. It also switches the package routes **on** for tests, so
  the signed external-approval links exist (in a real app they are off
  by default — see `config/workflow.php`).
- `tests/Support/` — test-only Action classes (`FailingNotifyAction`,
  `FlakyNotifyAction`, `RecordStepAction`, `CustomStepAction`). They live
  in the tests, never in `src/`.
- `tests/Feature/` — whole workflows, end to end.
- `tests/Unit/` — one class at a time.

## Writing your own test

```php
use Matrich\Workflow\Models\WorkflowRun;

it('routes a payment to the treasurer when it is over $1,000', function () {
    $run = startMoney(['amount' => 1500, 'payee' => 'Supplier Ltd']);

    engine()->approve($run->fresh(), 'notify_manager', 2, 'approved');
    engine()->approve($run->fresh(), 'notify_finance', 4, 'approved');

    expect($run->fresh()->status)->toBe(WorkflowRun::STATUS_WAITING_APPROVAL);
});
```

That is the whole pattern: start a workflow with `startLeave()` /
`startExpense()` / `startMoney()` (or build your own with
`makeWorkflow()`), act on it with `engine()->approve()` /
`engine()->reject()` / `engine()->approveViaToken()`, then `expect()` the
run's status, subject data, logs or approvals.

Need a step the examples do not have? Write one Action class, register it
in your test with `app(StepRegistry::class)->register('my_step', MyAction::class)`,
and add a step row with `makeWorkflow()`. See `RuleEngineTest` and
`StepRegistryTest` for examples.

> **A note on mail:** `NotifyApproverJob` and `SendExternalApprovalJob`
> currently **log** instead of sending real mail — the host app replaces
> the `Log` call with its own `Mail` (see `docs/approvals.md`). The tests
> prove the Jobs run, create the token and log the link; they do not (and
> cannot) prove an email arrived.

## Continuous integration (GitHub Actions)

Every push to `main` and every pull request runs the full Pest suite on
GitHub Actions — see `.github/workflows/tests.yml` and the badge at the
top of the README. The workflow sets up PHP 8.2, runs `composer install`,
then `vendor/bin/pest`. No secrets are needed: the package has no private
dependencies. Check the run at
[Actions](https://github.com/matovu001/laravel-workflow/actions) — a red
run means a test failed, and the log shows exactly which `it('...')`
case and why.
