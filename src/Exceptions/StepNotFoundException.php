<?php

namespace Matrich\Workflow\Exceptions;

/** Thrown when a step key has no Action registered in the StepRegistry. */
class StepNotFoundException extends WorkflowException
{
    public static function forKey(string $key): self
    {
        return new self("No Action registered for workflow step '{$key}'. Register it in config/workflow.php under 'steps', or with StepRegistry::register().");
    }
}
