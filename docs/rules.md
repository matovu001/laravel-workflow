# Rules — route a step on any field

A step's `rule` decides whether the step runs. The rule reads the **subject data** — the array you passed to `start()` (or the subject model's attributes). Any field works: `amount`, `days`, `qualification`, `role`, `department`, `country`, anything.

## One condition

```php
// Only run when the amount is over 500.
'rule' => ['field' => 'amount', 'operator' => '>', 'value' => 500],

// Only run for a qualified applicant.
'rule' => ['field' => 'qualification', 'operator' => 'in', 'value' => ['CPA', 'ACCA']],

// Only run for a department.
'rule' => ['field' => 'department', 'operator' => '=', 'value' => 'finance'],
```

## Operators

| Operator | Meaning |
|---|---|
| `=` | Equal to |
| `!=` | Not equal to |
| `>` | Greater than |
| `>=` | Greater than or equal to |
| `<` | Less than |
| `<=` | Less than or equal to |
| `in` | The field is one of the values |
| `not_in` | The field is none of the values |
| `contains` | The field contains the value (string or array) |

## AND / OR groups

```php
// Finance approval when the amount is over 500 AND the country is UG.
'rule' => ['all' => [
    ['field' => 'amount', 'operator' => '>', 'value' => 500],
    ['field' => 'country', 'operator' => '=', 'value' => 'UG'],
]],

// HR approval when the leave is long OR the employee is a contractor.
'rule' => ['any' => [
    ['field' => 'days', 'operator' => '>', 'value' => 5],
    ['field' => 'role', 'operator' => '=', 'value' => 'contractor'],
]],
```

Groups can nest: an `all` group can contain an `any` group, and so on.

## What happens when a rule does not match

The step is **skipped, not failed**. The engine writes a `skipped` row to `workflow_run_logs` and moves on to the next step. A skipped step never blocks the workflow.

## No rule

A step with no rule (or an empty rule) always runs.
