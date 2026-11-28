<?php

namespace Matrich\Workflow\Actions;

use Matrich\Workflow\Models\WorkflowRun;

/**
 * The base class for every workflow step.
 *
 * One Action = one step = one responsibility. An Action is invokable:
 * the engine calls it with the run and the step's config, and it returns
 * an ActionResult. It must NOT advance the workflow itself — the engine
 * does that. It must NOT do long-running work inline — dispatch a Job.
 *
 * To add a step:
 *   1. Create a class like this one (see ValidateLeaveBalanceAction).
 *   2. Register it: config/workflow.php 'steps' or StepRegistry::register().
 *   3. Add a workflow_definition_steps row with that step key.
 *
 * Compensation: if a step changes something that must be undone when a
 * later step fails, override compensate() in the Action that undoes it
 * (see DeductLeaveBalanceAction) and set 'compensates' on the step row.
 */
abstract class Action
{
    /**
     * Run the step. Return ActionResult::ok(), ::waitingApproval() or
     * ::failed('reason'). Throwing also fails the step (and the engine
     * will compensate the steps that already ran).
     */
    abstract public function handle(WorkflowRun $run, array $config): ActionResult;

    /** Undo this step's side effect. Only called during compensation. */
    public function compensate(WorkflowRun $run, array $config): void
    {
        // Most actions need no compensation. Override when yours does.
    }

    /** Should this step run as a queued Job instead of inline? */
    public function shouldQueue(): bool
    {
        return false;
    }
}
