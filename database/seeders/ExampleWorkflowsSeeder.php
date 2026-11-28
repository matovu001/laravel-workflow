<?php

namespace Matrich\Workflow\Database\Seeders;

use Illuminate\Database\Seeder;
use Matrich\Workflow\Support\ExampleWorkflows;

/**
 * Seed the three example workflows.
 *
 *   php artisan db:seed --class="Matrich\Workflow\Database\Seeders\ExampleWorkflowsSeeder"
 *
 * Or copy this file into your app's database/seeders and change the steps.
 */
class ExampleWorkflowsSeeder extends Seeder
{
    public function run(): void
    {
        ExampleWorkflows::leaveApproval();
        ExampleWorkflows::expenseApproval();
        ExampleWorkflows::moneyApproval();
    }
}
