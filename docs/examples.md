# Examples

Three workflows ship with the package. Seed them with:

```bash
php artisan db:seed --class="Matrich\Workflow\Database\Seeders\ExampleWorkflowsSeeder"
```

Or copy `src/Support/ExampleWorkflows.php` and change the steps.

## 1. Leave approval

Submit → ValidateBalance → NotifyManager → [manager approval] → if days > 5, NotifyHr → [HR approval] → DeductBalance → NotifyEmployee → Completed.

```php
$run = $engine->start('leave-approval', [
    'employee_id' => 1,
    'days' => 7,
    'leave_balance' => 20,
]);

$engine->approve($run, 'notify_manager', $managerId, 'approved');
$engine->approve($run, 'notify_hr', $hrId, 'approved');
// status: completed. Balance: 20 - 7 = 13.
```

A 3-day leave skips HR entirely (the rule `days > 5` does not match) and completes after the manager alone. If the balance is too small, the run fails at the validate step and nothing is deducted.

## 2. Expense approval

Validate → NotifyManager → [manager approval] → if amount > $500, NotifyFinance → [finance approval] → NotifyEmployee → Completed.

```php
// $100: finance is skipped.
$run = $engine->start('expense-approval', ['amount' => 100, 'description' => 'Team lunch']);
$engine->approve($run, 'notify_manager', $managerId, 'approved');
// status: completed.

// $750: finance must approve too.
$run = $engine->start('expense-approval', ['amount' => 750, 'description' => 'Conference travel']);
$engine->approve($run, 'notify_manager', $managerId, 'approved');
// status: waiting_approval (finance)
$engine->approve($run, 'notify_finance', $financeId, 'approved');
// status: completed.
```

## 3. Money approval — parallel + external

Validate → [manager + finance in parallel, both must approve] → if amount > $1,000, external treasurer by signed email link → ReleasePayment → NotifyEmployee → Completed.

```php
$run = $engine->start('money-approval', [
    'amount' => 1500,
    'payee' => 'Supplier Ltd',
    'external_approver_email' => 'treasurer@example.com',
]);

$engine->approve($run, 'notify_manager', $managerId, 'approved');
$engine->approve($run, 'notify_finance', $financeId, 'approved');
// The treasurer gets a signed link by email. They open it — no login —
// and approve. The payment is then released, exactly once.
```

Change the routing by changing the rows, not the code: the `$500` finance threshold, the `$1,000` external threshold, the `all` / `any` strategy and the approvers are all in `workflow_definition_steps`.
