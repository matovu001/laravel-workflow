<?php

namespace Matrich\Workflow\Support;

use Matrich\Workflow\Models\WorkflowDefinition;

/**
 * Creates the three example workflows from the docs.
 * Used by the tests and by the example seeder (database/seeders).
 * In your own app, copy one of these methods and change the steps.
 */
class ExampleWorkflows
{
    public static function leaveApproval(): WorkflowDefinition
    {
        $def = WorkflowDefinition::create([
            'slug' => 'leave-approval', 'name' => 'Leave Approval', 'version' => 1,
            'config' => ['hr_threshold_days' => 5],
        ]);

        $steps = [
            ['step_key' => 'validate_leave_balance', 'stage' => 1, 'sort_order' => 1],
            ['step_key' => 'notify_manager', 'stage' => 2, 'sort_order' => 1,
                'approvers' => ['type' => 'role', 'role' => 'manager']],
            ['step_key' => 'notify_hr', 'stage' => 3, 'sort_order' => 1,
                'approvers' => ['type' => 'role', 'role' => 'hr'],
                'rule' => ['field' => 'days', 'operator' => '>', 'value' => 5]],
            ['step_key' => 'deduct_leave_balance', 'stage' => 4, 'sort_order' => 1,
                'compensates' => 'deduct_leave_balance'],
            ['step_key' => 'notify_employee', 'stage' => 5, 'sort_order' => 1],
        ];

        foreach ($steps as $step) {
            $def->steps()->create($step);
        }

        return $def;
    }

    public static function expenseApproval(): WorkflowDefinition
    {
        $def = WorkflowDefinition::create([
            'slug' => 'expense-approval', 'name' => 'Expense Approval', 'version' => 1,
            'config' => ['finance_threshold' => 500],
        ]);

        $steps = [
            ['step_key' => 'validate_expense', 'stage' => 1, 'sort_order' => 1],
            ['step_key' => 'notify_manager', 'stage' => 2, 'sort_order' => 1,
                'approvers' => ['type' => 'role', 'role' => 'manager']],
            ['step_key' => 'notify_finance', 'stage' => 3, 'sort_order' => 1,
                'approvers' => ['type' => 'role', 'role' => 'finance'],
                'rule' => ['field' => 'amount', 'operator' => '>', 'value' => 500]],
            ['step_key' => 'notify_employee', 'stage' => 4, 'sort_order' => 1],
        ];

        foreach ($steps as $step) {
            $def->steps()->create($step);
        }

        return $def;
    }

    public static function moneyApproval(): WorkflowDefinition
    {
        $def = WorkflowDefinition::create([
            'slug' => 'money-approval', 'name' => 'Money Approval', 'version' => 1,
            'config' => ['external_threshold' => 1000],
        ]);

        $steps = [
            ['step_key' => 'validate_payment', 'stage' => 1, 'sort_order' => 1],
            // Parallel approvals: manager AND finance must both approve.
            ['step_key' => 'notify_manager', 'stage' => 2, 'sort_order' => 1,
                'parallel_group' => 'approvers', 'approval_strategy' => 'all',
                'approvers' => ['type' => 'role', 'role' => 'manager']],
            ['step_key' => 'notify_finance', 'stage' => 2, 'sort_order' => 2,
                'parallel_group' => 'approvers', 'approval_strategy' => 'all',
                'approvers' => ['type' => 'role', 'role' => 'finance']],
            // External treasurer, only for large payments.
            ['step_key' => 'notify_treasurer', 'stage' => 3, 'sort_order' => 1,
                'approvers' => ['type' => 'external', 'email' => 'treasurer@example.com'],
                'rule' => ['field' => 'amount', 'operator' => '>', 'value' => 1000]],
            ['step_key' => 'release_payment', 'stage' => 4, 'sort_order' => 1,
                'compensates' => 'release_payment'],
            ['step_key' => 'notify_employee', 'stage' => 5, 'sort_order' => 1],
        ];

        foreach ($steps as $step) {
            $def->steps()->create($step);
        }

        return $def;
    }
}
