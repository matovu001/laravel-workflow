<?php

namespace Matrich\Workflow\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Matrich\Workflow\Models\WorkflowRun;

/** Fired when this workflow event happens. Listen in your app to react (notify, audit, sync). */
class WorkflowCompleted
{
    use Dispatchable;

    public function __construct(public WorkflowRun $run, public array $context = [])
    {
    }
}
