# Configuration

## 1. Install

```bash
composer require matovu001/laravel-workflow
php artisan vendor:publish --tag=workflow-config
php artisan migrate
```

The publish step copies `config/workflow.php` into your app. The migrate step creates six tables:

| Table | What it holds |
|---|---|
| `workflow_definitions` | Workflow blueprints (slug, name, version, config) |
| `workflow_definition_steps` | One row per step (key, stage, order, group, approvers, rule, config) |
| `workflow_runs` | One row per running/finished workflow, with the subject snapshot |
| `workflow_run_logs` | The audit log — one row per step, skip, approval and compensation |
| `workflow_approvals` | One row per approver decision |
| `workflow_external_approval_tokens` | Signed-link tokens for external approvers |

## 2. The config file

Open `config/workflow.php`. The important settings:

```php
'queue' => env('WORKFLOW_QUEUE', 'default'),   // where Jobs run
'job_tries' => 3,                               // retries for a failed Job
'job_backoff' => [10, 30, 60],                  // seconds between retries

'external_approval' => [
    'token_ttl_hours' => 72,                    // how long a signed link lasts
    'route_prefix' => 'workflow/external-approval',
],

'load_routes' => false,   // true to load the package's approval routes

'steps' => [
    // step key => Action class. Add your own Actions here.
    'validate_leave_balance' => \Matrich\Workflow\Actions\ValidateLeaveBalanceAction::class,
],
```

## 3. Queues

Notifications, external approval emails and long-running steps run as Jobs. For them to actually run, your app needs a queue worker:

```bash
php artisan queue:table
php artisan migrate
php artisan queue:work
```

In local development you can use the `sync` driver instead — Jobs then run immediately, in the same request. That is what the tests do. Do not use `sync` in production for slow work: it blocks the web request.

## 4. Tables

You can rename the tables in `config/workflow.php` under `tables` — for example if your app already has a table called `workflow_runs`. Do that **before** running the migrations.
