# Testing

## Run the package tests

On your own machine (PHP is not installed on the machine this package was written on):

```bash
composer install
vendor/bin/phpunit
```

The tests use Orchestra Testbench with an in-memory SQLite database, and the queue set to `sync` so Jobs run immediately.

## What is covered

| Test | What it proves |
|---|---|
| `LeaveWorkflowTest` — 3-day leave | Completes after manager approval; HR skipped; balance deducted once |
| `LeaveWorkflowTest` — 7-day leave | Waits for HR after the manager; completes after HR |
| `LeaveWorkflowTest` — insufficient balance | Run fails at validation; nothing deducted |
| `LeaveWorkflowTest` — rejection | Run rejected; balance untouched |
| `LeaveWorkflowTest` — double approval | Approving twice is idempotent; deducted exactly once |
| `ExpenseWorkflowTest` | $100 skips finance; $750 waits for finance |
| `ParallelApprovalTest` | `all` waits for both approvers; `any` completes after one |
| `ExternalApprovalTest` | Treasurer approves via token; the link cannot be reused |
| `CompensationTest` | A failing step after deduction compensates in reverse; days put back |
| `ConditionEvaluatorTest` | Amount, qualification, department, AND/OR groups |
| `StepRegistryTest` | Unknown step keys throw a clear exception |

## Writing your own test

```php
use Matrich\Workflow\Services\WorkflowEngine;
use Matrich\Workflow\Support\ExampleWorkflows;
use Matrich\Workflow\Tests\TestCase;

class MyWorkflowTest extends TestCase
{
    /** @test */
    public function it_routes_by_qualification(): void
    {
        ExampleWorkflows::leaveApproval();
        $engine = app(WorkflowEngine::class);

        $run = $engine->start('leave-approval', [
            'employee_id' => 1, 'days' => 3, 'leave_balance' => 20,
            'qualification' => 'CPA',
        ]);

        $this->assertSame('waiting_approval', $run->status);
    }
}
```

Extend `Matrich\Workflow\Tests\TestCase` — it boots Testbench, loads the package migrations and sets the queue to `sync` for you.
