# matovu001/laravel-workflow

[![Tests](https://github.com/matovu001/laravel-workflow/actions/workflows/tests.yml/badge.svg)](https://github.com/matovu001/laravel-workflow/actions/workflows/tests.yml)

A database-configurable workflow engine for Laravel 12 and 13.

## Requirements

- PHP 8.2 or newer (PHP 8.3+ is required when running on Laravel 13)
- Laravel 12 or 13 (`illuminate/* ^12.0|^13.0`)

Build workflows with **sequential and parallel steps**, **internal and external approvals**, and **rule-based routing** — without editing the engine. Steps live in the database, every step is a small single-purpose **Action** class, and long-running work runs as queued **Jobs**.

> **⚠️ Not verified on this machine:** PHP is **not installed** on the machine this package was written on, so `php -l`, `composer install` and `vendor/bin/pest` could **not** be run here. Before you trust this package, run on your own machine:
>
> ```bash
> composer install
> vendor/bin/pest
> ```
>
> and report any errors. The code was written carefully, but only your machine can prove it runs.

## What it does

| Feature | How |
|---|---|
| Sequential steps | Stages run in order: 1, 2, 3… |
| Parallel steps | Steps in a `parallel_group` run together; approval strategy `all`, `any` or `majority` |
| Internal approvals | By user id or role; the workflow pauses until someone approves |
| External approvals | A signed, expiring email link — no login needed |
| Rule-based routing | A step only runs when its rule matches — amount, days, qualification, role, department, country, anything on the subject |
| Database-configurable | Steps, order, thresholds and on/off switches are rows in `workflow_definitions` / `workflow_definition_steps` |
| Builder UI in the package | Blade + Tailwind admin at `/workflow-ui` (opt-in via `workflow.ui.enabled`): create/edit/version workflows in the browser — see [docs/workflow-ui.md](docs/workflow-ui.md) |
| Optional React Flow builder | For React + Inertia apps only: `php artisan workflow:install-react-builder` auto-detects React from `package.json`, asks, then installs a drag-and-drop builder into the app. Non-React apps get nothing |
| Optional Livewire builder | For Livewire apps only: `php artisan workflow:install-livewire-builder` auto-detects `livewire/livewire` from `composer.json`, asks, then installs a drag-and-drop stage-board builder (Livewire component + SortableJS). Non-Livewire apps get nothing |
| Action pattern | One Action class per step. Adding a step = adding one class + one row |
| Jobs | Notifications, external emails and heavy steps run as queued Jobs with retries |
| Safe | Idempotent side effects, row locks, compensation in reverse, audit log after every step, events for everything |

## Install — 5 minutes

> **Note:** this package is not on Packagist yet (verified 2026-12-03).
> Until it is submitted there, add it as a VCS repository first — a plain
> `composer require` fails with "Could not find a matching version".

```bash
composer config repositories.laravel-workflow vcs https://github.com/matovu001/laravel-workflow
composer require matovu001/laravel-workflow
```

> **Seeder bug in v0.1.1 (fixed locally, pending next tag):** the
> `ExampleWorkflowsSeeder` class was not autoloadable in v0.1.1 — its file
> lives in `database/seeders/` but `composer.json` only autoloaded `src/`.
> The fix adds a PSR-4 mapping for `database/seeders/` to `composer.json`
> (plus a regression test, `tests/Feature/SeederTest.php`). On v0.1.1,
> seed by calling `\Matrich\Workflow\Support\ExampleWorkflows::leaveApproval()`
> (and `expenseApproval()` / `moneyApproval()`) from Tinker instead.

```bash
php artisan vendor:publish --tag=workflow-config
php artisan migrate
php artisan queue:table
php artisan migrate
```

Then seed the examples (optional):

```bash
php artisan db:seed --class="Matrich\Workflow\Database\Seeders\ExampleWorkflowsSeeder"
```

## Your first workflow — leave approval, in 5 lines

```php
use Matrich\Workflow\Services\WorkflowEngine;

$engine = app(WorkflowEngine::class);

// Start it. The engine runs the steps, pauses for the manager,
// and finishes when everyone has approved.
$run = $engine->start('leave-approval', [
    'employee_id' => 1,
    'days' => 3,
    'leave_balance' => 20,
]);

// A manager approves (for example from your controller):
$engine->approve($run, 'notify_manager', $managerId, 'approved');

// Check it:
$run->fresh()->status; // 'completed'
```

That is the whole pattern. Everything else — the rules, the steps, the approvers — lives in the database. See [docs/examples.md](docs/examples.md) for the leave, expense and money-approval examples in full.

## How a workflow is defined

A **definition** is a blueprint (`workflow_definitions`): slug, name, version, config.
A **step** (`workflow_definition_steps`) is one row per step:

| Column | Meaning |
|---|---|
| `step_key` | The key the StepRegistry maps to an Action class |
| `stage` / `sort_order` | When the step runs |
| `parallel_group` | Steps sharing a group run in parallel |
| `approval_strategy` | `all` / `any` / `majority` |
| `approvers` | Who approves: `{"type":"role","role":"manager"}` or `{"type":"external","email":"…"}` |
| `rule` | A condition on the subject, e.g. `{"field":"amount","operator":">","value":500}` |
| `config` | Step settings (thresholds, messages) |
| `is_active` | Turn a step off without deleting it |
| `compensates` | The step that undoes this one if a later step fails |

Runs snapshot the definition version they started with, so changing a definition never rewrites a workflow that is already running.

## Documentation

- [docs/configuration.md](docs/configuration.md) — config file, tables, queues
- [docs/defining-workflows.md](docs/defining-workflows.md) — definitions and steps, in the database or in code
- [docs/rules.md](docs/rules.md) — the rule engine: any field, any operator, AND/OR groups
- [docs/approvals.md](docs/approvals.md) — internal and external approvals
- [docs/parallel-steps.md](docs/parallel-steps.md) — parallel groups and approval strategies
- [docs/actions-and-jobs.md](docs/actions-and-jobs.md) — the Action pattern and queued Jobs
- [docs/events.md](docs/events.md) — every event the engine fires
- [docs/examples.md](docs/examples.md) — leave, expense and money approval, end to end
- [docs/testing.md](docs/testing.md) — running the tests, writing your own
- [docs/workflow-ui.md](docs/workflow-ui.md) — the Workflow Builder UI: create/edit/activate/version workflows in the browser

## Tests

```bash
vendor/bin/pest
```

Tests are written in [Pest](https://pestphp.com/), every test an `it('...')` case with `expect()` assertions — see [docs/testing.md](docs/testing.md).

Tests cover the sequential happy path (leave, expense, money), parallel `all` / `any` / `majority` including rejection in a parallel group, the rule engine (every operator, AND/OR groups, routing by amount, days, qualification, role, department and country), internal and external approvals (expired, reused and forged tokens, signed links with no login), idempotent deduct/release, compensation in reverse, retry, the audit log, every event, definition versioning, the step registry, and the queued Jobs.

## AI guidelines (Laravel Boost)

This project follows Laravel's official AI guidelines via
[Laravel Boost](https://laravel.com/docs/13.x/ai). In an app using this
package, install Boost with `composer require laravel/boost --dev` and
`php artisan boost:install`. The package's own project rules for AI
agents live in `.ai/guidelines/` in this repo.

## License

MIT. See [LICENSE](LICENSE).
