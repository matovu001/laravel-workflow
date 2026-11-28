# Parallel steps

Steps in the same **stage** that share a `parallel_group` run together. The workflow waits for the group before moving to the next stage.

## Example — manager AND finance, at the same time

```php
// Stage 2, same group, both must approve ('all').
['step_key' => 'notify_manager', 'stage' => 2, 'sort_order' => 1,
    'parallel_group' => 'approvers', 'approval_strategy' => 'all',
    'approvers' => ['type' => 'role', 'role' => 'manager']],
['step_key' => 'notify_finance', 'stage' => 2, 'sort_order' => 2,
    'parallel_group' => 'approvers', 'approval_strategy' => 'all',
    'approvers' => ['type' => 'role', 'role' => 'finance']],
```

The manager approves → the workflow still waits. Finance approves → the group is satisfied and the workflow moves on. Neither approver is notified twice: once a step is waiting, the engine does not run its Action again on resume.

## Approval strategies

| Strategy | The group is satisfied when… |
|---|---|
| `all` | Every approver approved |
| `any` | At least one approver approved |
| `majority` | More than half of the approvers approved |

Set the strategy on the step (`approval_strategy` column). Steps in a group are judged together: `any` means any one of the parallel approvers, not any one per step.

## Parallel without approvals

A parallel group does not need approvers. Two notification Actions in the same group both run in the same stage, and the workflow moves on when both are done. (In this release the engine runs them one after another inside the stage; the group is about **waiting together**, not about threads. If you need true concurrency, make the Actions dispatch Jobs — see [actions-and-jobs.md](actions-and-jobs.md).)

## Mixing sequential and parallel

Stages are sequential; groups are parallel inside a stage. So this is valid and common:

- Stage 1: validate (sequential)
- Stage 2: manager + finance in parallel
- Stage 3: external treasurer (sequential, only when the amount rule matches)
- Stage 4: release the payment
