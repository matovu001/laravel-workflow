# Defining workflows

A workflow has two parts: a **definition** (the blueprint) and **steps** (the rows that make it up). Both live in the database, so you can change them without deploying code.

## Step 1 — Create a definition

In code (for example in a seeder):

```php
use Matrich\Workflow\Models\WorkflowDefinition;

$definition = WorkflowDefinition::create([
    'slug' => 'leave-approval',
    'name' => 'Leave Approval',
    'version' => 1,
    'config' => ['hr_threshold_days' => 5],
]);
```

Or use the example seeder that ships with the package:

```bash
php artisan db:seed --class="Matrich\Workflow\Database\Seeders\ExampleWorkflowsSeeder"
```

## Step 2 — Add steps

Each step is a row. The order is `stage`, then `sort_order` inside the stage.

```php
$definition->steps()->create([
    'step_key' => 'validate_leave_balance',
    'stage' => 1,
    'sort_order' => 1,
]);

$definition->steps()->create([
    'step_key' => 'notify_manager',
    'stage' => 2,
    'sort_order' => 1,
    'approvers' => ['type' => 'role', 'role' => 'manager'],
]);

$definition->steps()->create([
    'step_key' => 'notify_hr',
    'stage' => 3,
    'sort_order' => 1,
    'approvers' => ['type' => 'role', 'role' => 'hr'],
    // Only runs when the rule matches — see docs/rules.md.
    'rule' => ['field' => 'days', 'operator' => '>', 'value' => 5],
]);

$definition->steps()->create([
    'step_key' => 'deduct_leave_balance',
    'stage' => 4,
    'sort_order' => 1,
    'compensates' => 'deduct_leave_balance', // undo this step if a later step fails
]);
```

## Step 3 — Start it

```php
$engine = app(\Matrich\Workflow\Services\WorkflowEngine::class);

$run = $engine->start('leave-approval', [
    'employee_id' => 1,
    'days' => 3,
    'leave_balance' => 20,
]);
```

The second argument is the **subject data** — the fields the rules read. It can also be an Eloquent model; the engine stores its attributes as the subject data.

## Versions

When you change a definition, create a new version (a new row with the same slug and a higher `version`) and deactivate the old one. Runs snapshot the version they started with, so a workflow that is already running keeps the old steps, and new workflows get the new ones.
