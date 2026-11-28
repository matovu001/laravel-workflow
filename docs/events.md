# Events

The engine fires an event for every lifecycle change. Listen in your app to send mail, update a dashboard, sync another system, or write extra audit records.

| Event | When it fires |
|---|---|
| `WorkflowStarted` | A run is created |
| `StepCompleted` | A step finishes successfully |
| `ApprovalRequested` | A step pauses for approval |
| `Approved` | An approver approves |
| `Rejected` | An approver rejects |
| `WorkflowCompleted` | The last step finished |
| `WorkflowFailed` | A step failed |
| `Compensated` | Completed steps were undone in reverse |

Every event carries the `WorkflowRun` and a `context` array (for example `['step' => 'notify_manager']`).

## Listening

```php
// app/Listeners/SendApprovalEmail.php
namespace App\Listeners;

use Matrich\Workflow\Events\ApprovalRequested;

class SendApprovalEmail
{
    public function handle(ApprovalRequested $event): void
    {
        // $event->run, $event->context['step']
        // Send the real email here.
    }
}
```

Register it in `app/Providers/EventServiceProvider.php` (or with `Event::listen` in a service provider):

```php
protected $listen = [
    \Matrich\Workflow\Events\ApprovalRequested::class => [
        \App\Listeners\SendApprovalEmail::class,
    ],
    \Matrich\Workflow\Events\WorkflowCompleted::class => [
        \App\Listeners\NotifyRequester::class,
    ],
];
```
