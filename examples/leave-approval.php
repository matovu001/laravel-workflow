<?php

/**
 * Example: leave approval, end to end.
 *
 * Run this in a Laravel app that has matovu001/laravel-workflow
 * installed and the example workflows seeded:
 *
 *   php artisan db:seed --class="Matrich\Workflow\Database\Seeders\ExampleWorkflowsSeeder"
 *
 * Then, for example, paste this into a route or a Tinker session.
 */

use Matrich\Workflow\Services\WorkflowEngine;

$engine = app(WorkflowEngine::class);

// 1. An employee requests 7 days of leave. They have 20 days left.
$run = $engine->start('leave-approval', [
    'employee_id' => 1,
    'days' => 7,
    'leave_balance' => 20,
]);

echo "After start: {$run->status}\n"; // waiting_approval (manager)

// 2. The manager approves.
$engine->approve($run->fresh(), 'notify_manager', 2, 'approved');
echo "After manager: {$run->fresh()->status}\n"; // waiting_approval (HR, because 7 > 5)

// 3. HR approves.
$engine->approve($run->fresh(), 'notify_hr', 3, 'approved');

$run = $run->fresh();
echo "After HR: {$run->status}\n"; // completed
echo "Balance left: {$run->subject_data['leave_balance']}\n"; // 13
