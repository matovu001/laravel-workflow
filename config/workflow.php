<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Workflow tables
    |--------------------------------------------------------------------------
    | Override these if your app already uses one of these table names.
    */
    'tables' => [
        'definitions' => 'workflow_definitions',
        'definition_steps' => 'workflow_definition_steps',
        'runs' => 'workflow_runs',
        'run_logs' => 'workflow_run_logs',
        'approvals' => 'workflow_approvals',
        'external_tokens' => 'workflow_external_approval_tokens',
    ],

    /*
    |--------------------------------------------------------------------------
    | Default queue
    |--------------------------------------------------------------------------
    | Jobs (notifications, external approval emails, long-running steps)
    | are dispatched to this queue. Set it to null to use the default queue.
    */
    'queue' => env('WORKFLOW_QUEUE', 'default'),

    /*
    |--------------------------------------------------------------------------
    | Job retries
    |--------------------------------------------------------------------------
    | How many times a failed step job is retried, and the backoff in
    | seconds between attempts. A step that fails after its retries is
    | marked failed and the workflow is compensated (see docs).
    */
    'job_tries' => 3,
    'job_backoff' => [10, 30, 60],

    /*
    |--------------------------------------------------------------------------
    | External approvals
    |--------------------------------------------------------------------------
    | External approvers get a signed link instead of a login. The token
    | expires after this many hours. The link is signed with your app key,
    | so it cannot be forged.
    */
    'external_approval' => [
        'token_ttl_hours' => 72,
        'route_prefix' => 'workflow/external-approval',
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    | Set to true to load the package's approval routes automatically.
    | They are disabled by default: most apps mount them behind their
    | own auth middleware instead. See docs/approvals.md.
    */
    'load_routes' => false,

    /*
    |--------------------------------------------------------------------------
    | Workflow Builder UI
    |--------------------------------------------------------------------------
    | A small Blade + Tailwind admin UI for creating and editing workflow
    | definitions and their steps — no seeder or Tinker needed.
    | Disabled by default. When enabled, its routes are loaded at
    | /{path} behind the middleware you list here — keep 'auth' (and add
    | your own admin/role middleware) in a real app: anyone who can reach
    | this UI can change how every workflow routes.
    | Views are publishable: php artisan vendor:publish --tag=workflow-views
    */
    'ui' => [
        'enabled' => env('WORKFLOW_UI_ENABLED', false),
        'path' => env('WORKFLOW_UI_PATH', 'workflow-ui'),
        'middleware' => ['web', 'auth'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Step registry
    |--------------------------------------------------------------------------
    | Map a step key (the string stored in the database) to the Action
    | class that runs it. Add your own Actions here — or register them
    | at runtime with StepRegistry::register('my_step', MyAction::class).
    | Adding a step never means editing the engine.
    */
    'steps' => [
        // Leave approval example
        'validate_leave_balance' => \Matrich\Workflow\Actions\ValidateLeaveBalanceAction::class,
        'notify_manager' => \Matrich\Workflow\Actions\NotifyManagerAction::class,
        'notify_hr' => \Matrich\Workflow\Actions\NotifyHrAction::class,
        'deduct_leave_balance' => \Matrich\Workflow\Actions\DeductLeaveBalanceAction::class,
        'notify_employee' => \Matrich\Workflow\Actions\NotifyEmployeeAction::class,
        // Expense approval example
        'validate_expense' => \Matrich\Workflow\Actions\ValidateExpenseAction::class,
        'notify_finance' => \Matrich\Workflow\Actions\NotifyFinanceAction::class,
        // Money approval example
        'validate_payment' => \Matrich\Workflow\Actions\ValidatePaymentAction::class,
        'notify_treasurer' => \Matrich\Workflow\Actions\NotifyTreasurerAction::class,
        'release_payment' => \Matrich\Workflow\Actions\ReleasePaymentAction::class,
    ],
];
