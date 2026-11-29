<?php

namespace Matrich\Workflow\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Matrich\Workflow\Actions\ActionResult;
use Matrich\Workflow\Events\ApprovalRequested;
use Matrich\Workflow\Events\Approved;
use Matrich\Workflow\Events\Compensated;
use Matrich\Workflow\Events\Rejected;
use Matrich\Workflow\Events\StepCompleted;
use Matrich\Workflow\Events\WorkflowCompleted;
use Matrich\Workflow\Events\WorkflowFailed;
use Matrich\Workflow\Events\WorkflowStarted;
use Matrich\Workflow\Exceptions\ApprovalException;
use Matrich\Workflow\Exceptions\WorkflowException;
use Matrich\Workflow\Jobs\RunStepJob;
use Matrich\Workflow\Models\ExternalApprovalToken;
use Matrich\Workflow\Models\WorkflowApproval;
use Matrich\Workflow\Models\WorkflowDefinition;
use Matrich\Workflow\Models\WorkflowDefinitionStep;
use Matrich\Workflow\Models\WorkflowRun;
use Matrich\Workflow\Models\WorkflowRunLog;
use Matrich\Workflow\Rules\ConditionEvaluator;

/**
 * The workflow engine.
 *
 * This is the ONLY class that advances a workflow. Actions do one step;
 * Jobs do slow work; this class decides what runs next, when to pause
 * for approval, when a step is skipped, and when to compensate.
 *
 * Lifecycle:
 *   start()  -> creates the run, snapshots the definition version
 *   run()    -> executes stages in order until approval / completion / failure
 *   approve() / reject() -> record a decision; resume when the strategy is met
 *   retry()  -> re-run from the current stage after a failure
 *   compensate() -> undo completed steps in reverse order
 *
 * State is checkpointed after every step (a workflow_run_logs row),
 * so a queued or crashed run can always resume from its last checkpoint.
 */
class WorkflowEngine
{
    public function __construct(protected StepRegistry $registry)
    {
    }

    // ------------------------------------------------------------------
    // Starting a workflow
    // ------------------------------------------------------------------

    /**
     * Start a workflow for a subject.
     *
     * @param string $definitionSlug  e.g. 'leave-approval'
     * @param Model|array $subject    the Eloquent model, or plain data
     * @param mixed $startedBy        user id (or null)
     */
    public function start(string $definitionSlug, Model|array $subject, mixed $startedBy = null): WorkflowRun
    {
        $definition = WorkflowDefinition::findActive($definitionSlug)
            ?? throw new WorkflowException("No active workflow definition '{$definitionSlug}'.");

        [$subjectType, $subjectId, $data] = $this->subjectParts($subject);

        $run = WorkflowRun::create([
            'definition_id' => $definition->id,
            'definition_slug' => $definition->slug,
            'definition_version' => $definition->version,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_data' => $data,
            'status' => WorkflowRun::STATUS_PENDING,
            'started_by' => $startedBy,
        ]);

        WorkflowStarted::dispatch($run);
        $this->log($run, 'start', null, 'started', "Workflow '{$definitionSlug}' started.");

        return $this->run($run);
    }

    /** Start the same workflow in the background (queued Job). */
    public function startAsync(string $definitionSlug, Model|array $subject, mixed $startedBy = null): WorkflowRun
    {
        $run = $this->start($definitionSlug, $subject, $startedBy);
        RunStepJob::dispatch($run);

        return $run;
    }

    // ------------------------------------------------------------------
    // Running / resuming
    // ------------------------------------------------------------------

    /** Execute stages in order until the run waits, completes or fails. */
    public function run(WorkflowRun $run): WorkflowRun
    {
        $run = $run->fresh();

        if ($run->isFinished()) {
            return $run;
        }

        $run->update(['status' => WorkflowRun::STATUS_RUNNING]);

        $steps = $this->stepsFor($run);

        foreach ($this->stages($steps) as $stage) {
            $run->update(['current_stage' => $stage]);
            $stageSteps = $steps->where('stage', $stage);

            $waiting = $this->runStage($run, $stageSteps);

            if ($waiting) {
                return $run->fresh(); // paused for approval
            }

            if ($run->fresh()->isFinished()) {
                return $run->fresh(); // failed / rejected inside the stage
            }
        }

        return $this->complete($run);
    }

    /**
     * Run one stage. Returns true when the run must pause for approval.
     * Steps in the same parallel_group run together; the stage waits
     * until the group's approval strategy is satisfied.
     */
    protected function runStage(WorkflowRun $run, $stageSteps): bool
    {
        $waiting = false;

        foreach ($stageSteps->groupBy(fn ($s) => $s->parallel_group ?? "single-{$s->id}") as $group) {
            foreach ($group as $step) {
                if (! ConditionEvaluator::matches($step->rule, $run->subject_data ?? [])) {
                    $this->log($run, $step->step_key, $step->stage, 'skipped', "Step '{$step->step_key}' skipped: rule did not match.");
                    continue;
                }

                if ($this->alreadyCompleted($run, $step)) {
                    continue; // resuming a run never re-runs a completed step
                }

                // Resuming after an approval: the step's Action already
                // ran (it asked for the approval). Do not run it again —
                // the satisfied strategy is the step's completion.
                if ($step->requiresApproval() && $this->strategySatisfied($run, $step->step_key)) {
                    $this->log($run, $step->step_key, $step->stage, 'completed', "Step '{$step->step_key}' approved.");
                    continue;
                }

                // Still waiting on this step's approval (e.g. one approver
                // of a parallel group has approved, another has not):
                // do not notify again, just keep waiting.
                if ($step->requiresApproval() && $this->hasPendingApproval($run, $step->step_key)) {
                    $waiting = true;
                    continue;
                }

                $result = $this->executeStep($run, $step);

                if ($result->isFailed()) {
                    $this->fail($run, $step, $result->message ?? 'Step failed.');
                    return false;
                }

                if ($result->isWaitingApproval()) {
                    $this->requestApproval($run, $step);
                    $waiting = true;
                }
            }
        }

        if ($waiting) {
            $run->update(['status' => WorkflowRun::STATUS_WAITING_APPROVAL]);
        }

        return $waiting;
    }

    /** Execute one step's Action and checkpoint the result. */
    protected function executeStep(WorkflowRun $run, WorkflowDefinitionStep $step): ActionResult
    {
        $action = $this->registry->make($step->step_key);

        if ($action->shouldQueue()) {
            RunStepJob::dispatch($run);
            return ActionResult::waitingApproval('Step queued.');
        }

        try {
            $result = $action->handle($run->fresh(), $step->config ?? []);
        } catch (\Throwable $e) {
            return ActionResult::failed($e->getMessage());
        }

        if ($result->isOk()) {
            $this->log($run, $step->step_key, $step->stage, 'completed', $result->message);
            StepCompleted::dispatch($run->fresh(), ['step' => $step->step_key]);
        }

        return $result;
    }

    // ------------------------------------------------------------------
    // Approvals
    // ------------------------------------------------------------------

    /** Create the pending approval rows for a step and fire the event. */
    protected function requestApproval(WorkflowRun $run, WorkflowDefinitionStep $step): void
    {
        $approvers = $step->approvers ?? [];

        foreach ($this->approverIdentities($approvers) as $identity) {
            WorkflowApproval::firstOrCreate([
                'run_id' => $run->id,
                'step_key' => $step->step_key,
                'stage' => $step->stage,
                'approver_type' => $identity['type'],
                'approver_id' => $identity['id'] ?? null,
                'approver_email' => $identity['email'] ?? null,
            ]);
        }

        $this->log($run, $step->step_key, $step->stage, 'waiting_approval', "Approval requested for '{$step->step_key}'.");
        ApprovalRequested::dispatch($run->fresh(), ['step' => $step->step_key]);
    }

    /**
     * Record an internal approver's decision. Idempotent: deciding twice
     * with the same decision returns the first decision.
     */
    public function approve(WorkflowRun $run, string $stepKey, mixed $approverId, string $decision, ?string $comment = null): WorkflowApproval
    {
        return $this->recordDecision($run, $stepKey, 'user', $approverId, null, $decision, $comment);
    }

    public function reject(WorkflowRun $run, string $stepKey, mixed $approverId, ?string $comment = null): WorkflowApproval
    {
        return $this->recordDecision($run, $stepKey, 'user', $approverId, null, 'rejected', $comment);
    }

    /** Record an external approver's decision (used after a signed link). */
    public function approveExternal(WorkflowRun $run, string $stepKey, string $decision, ?string $comment = null): WorkflowApproval
    {
        $token = ExternalApprovalToken::where('run_id', $run->id)
            ->where('step_key', $stepKey)
            ->whereNull('used_at')
            ->latest()
            ->first();

        $approval = $this->recordDecision(
            $run, $stepKey, 'external', null, $token?->approver_email, $decision, $comment
        );

        $token?->update(['used_at' => now()]);

        return $approval;
    }

    /** Approve / reject via a signed external token. Throws if the token is unusable. */
    public function approveViaToken(string $token, string $decision, ?string $comment = null): WorkflowApproval
    {
        $record = ExternalApprovalToken::where('token', $token)->first()
            ?? throw new ApprovalException('Unknown approval token.');

        if (! $record->isUsable()) {
            throw new ApprovalException('This approval link has expired or was already used.');
        }

        $run = WorkflowRun::findOrFail($record->run_id);

        return $this->approveExternal($run, $record->step_key, $decision, $comment);
    }

    protected function recordDecision(
        WorkflowRun $run, string $stepKey, string $type,
        mixed $approverId, ?string $email, string $decision, ?string $comment,
    ): WorkflowApproval {
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new ApprovalException("Decision must be 'approved' or 'rejected'.");
        }

        $approval = WorkflowApproval::where('run_id', $run->id)
            ->where('step_key', $stepKey)
            ->where(function ($query) use ($type, $approverId, $email) {
                if ($type === 'user') {
                    // An internal ('user') decision can claim either a row
                    // addressed to that specific user, or a role row — any
                    // user holding that role may approve it. (Before this
                    // fix, role rows could never be approved: they were
                    // stored with approver_type 'role', but this query
                    // only ever looked for 'user'.)
                    $query->where(function ($q) use ($approverId) {
                        $q->where('approver_type', 'user')->where('approver_id', $approverId);
                    })->orWhere('approver_type', 'role');
                } else {
                    $query->where('approver_type', $type);

                    if ($approverId !== null) {
                        $query->where('approver_id', $approverId);
                    }

                    if ($email !== null) {
                        $query->where('approver_email', $email);
                    }
                }
            })
            ->first();

        if ($approval === null) {
            throw new ApprovalException("No pending approval for step '{$stepKey}' for this approver.");
        }

        if ($approval->isDecided()) {
            return $approval; // idempotent: the first decision stands
        }

        $approval->update([
            'decision' => $decision,
            'comment' => $comment,
            'decided_at' => now(),
            // A role row is claimed by the user who decided it, so the
            // audit log shows who actually approved.
            'approver_id' => $approverId ?? $approval->approver_id,
        ]);

        $this->log($run, $stepKey, $approval->stage, $decision, "Step '{$stepKey}' {$decision} by {$type} approver.");

        if ($decision === 'rejected') {
            Rejected::dispatch($run->fresh(), ['step' => $stepKey]);
            $this->compensate($run->fresh());
            $run->update(['status' => WorkflowRun::STATUS_REJECTED]);
            return $approval;
        }

        Approved::dispatch($run->fresh(), ['step' => $stepKey]);

        if ($this->strategySatisfied($run, $stepKey)) {
            $this->log($run, $stepKey, $approval->stage, 'completed', "Approval strategy satisfied for '{$stepKey}'.");
            $this->run($run->fresh());
        }

        return $approval;
    }

    /**
     * Is the step's approval strategy satisfied?
     * 'all' — every approver approved. 'any' — at least one approved.
     * 'majority' — more than half of the approvers approved.
     *
     * Steps that share a parallel_group are judged as a group: the
     * counts above are taken across every step in the group, so 'any'
     * really means "any one of the parallel approvers".
     */
    public function strategySatisfied(WorkflowRun $run, string $stepKey): bool
    {
        $step = $this->stepsFor($run)->firstWhere('step_key', $stepKey);
        $strategy = $step?->approval_strategy ?? 'all';

        $stepKeys = [$stepKey];

        if ($step !== null && $step->isParallel()) {
            $stepKeys = $this->stepsFor($run)
                ->where('stage', $step->stage)
                ->where('parallel_group', $step->parallel_group)
                ->pluck('step_key')
                ->all();
        }

        $approvals = WorkflowApproval::where('run_id', $run->id)->whereIn('step_key', $stepKeys)->get();
        $total = $approvals->count();
        $approved = $approvals->where('decision', 'approved')->count();

        if ($total === 0) {
            return false;
        }

        return match ($strategy) {
            'any' => $approved >= 1,
            'majority' => $approved > ($total / 2),
            default => $approved === $total, // 'all'
        };
    }

    // ------------------------------------------------------------------
    // Retry, failure, compensation, completion
    // ------------------------------------------------------------------

    /** Re-run a failed run from its current stage. */
    public function retry(WorkflowRun $run): WorkflowRun
    {
        if ($run->status !== WorkflowRun::STATUS_FAILED) {
            throw new WorkflowException("Only a failed run can be retried (current status: {$run->status}).");
        }

        $run->update(['status' => WorkflowRun::STATUS_RUNNING]);

        return $this->run($run);
    }

    protected function fail(WorkflowRun $run, WorkflowDefinitionStep $step, string $message): WorkflowRun
    {
        $this->log($run, $step->step_key, $step->stage, 'failed', $message);
        WorkflowFailed::dispatch($run->fresh(), ['step' => $step->step_key, 'message' => $message]);

        // Compensate first, then mark the run failed. compensate() sets
        // the status to 'compensated' while it works, so the final
        // status must be set after it — otherwise a failed run would
        // never be 'failed', and retry() (which only accepts failed
        // runs) could never be used.
        $this->compensate($run->fresh());

        $run->update(['status' => WorkflowRun::STATUS_FAILED]);

        return $run->fresh();
    }

    /**
     * Undo completed steps in REVERSE order. Each step's compensating
     * Action is called (see Action::compensate()).
     */
    public function compensate(WorkflowRun $run): WorkflowRun
    {
        // reorder() first: the logs() relation already orders by id
        // ASCENDING, and a second orderBy would only break ties — so
        // without it, compensation would run in forward order, not
        // reverse. (Caught by CI run #3: 'undid:a' came before 'undid:b'.)
        $completed = $run->logs()->where('status', 'completed')->reorder()->orderByDesc('id')->get();

        foreach ($completed as $log) {
            // Only undo this particular completion if it has not
            // already been undone: a 'compensated' log for the same
            // step, written AFTER this 'completed' log, means this
            // run of the step is already undone. (A step can have
            // two 'completed' logs if it ran, was compensated, then
            // ran again on a retry — the second run still needs
            // undoing, the first one does not.)
            $alreadyUndone = $run->logs()
                ->where('step_key', $log->step_key)
                ->where('status', 'compensated')
                ->where('id', '>', $log->id)
                ->exists();

            if ($alreadyUndone) {
                continue;
            }

            $step = $this->stepsFor($run)->firstWhere('step_key', $log->step_key);

            if ($step === null || empty($step->compensates)) {
                continue;
            }

            try {
                $action = $this->registry->make($step->compensates);
                $action->compensate($run->fresh(), $step->config ?? []);
                $this->log($run, $log->step_key, $log->stage, 'compensated', "Step '{$log->step_key}' compensated.");
            } catch (\Throwable $e) {
                $this->log($run, $log->step_key, $log->stage, 'compensation_failed', $e->getMessage());
            }
        }

        Compensated::dispatch($run->fresh());
        $run->update(['status' => WorkflowRun::STATUS_COMPENSATED]);

        return $run->fresh();
    }

    protected function complete(WorkflowRun $run): WorkflowRun
    {
        $run->update(['status' => WorkflowRun::STATUS_COMPLETED, 'current_stage' => null]);
        $this->log($run, 'complete', null, 'completed', 'Workflow completed.');
        WorkflowCompleted::dispatch($run->fresh());

        return $run->fresh();
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    protected function stepsFor(WorkflowRun $run)
    {
        return WorkflowDefinitionStep::where('definition_id', $run->definition_id)
            ->where('is_active', true)
            ->orderBy('stage')
            ->orderBy('sort_order')
            ->get();
    }

    protected function stages($steps): array
    {
        return $steps->pluck('stage')->unique()->sort()->values()->all();
    }

    protected function hasPendingApproval(WorkflowRun $run, string $stepKey): bool
    {
        return WorkflowApproval::where('run_id', $run->id)
            ->where('step_key', $stepKey)
            ->whereNull('decision')
            ->exists();
    }

    protected function alreadyCompleted(WorkflowRun $run, WorkflowDefinitionStep $step): bool
    {
        // A step counts as completed only if its latest outcome is a
        // completion. A step that was completed and then compensated
        // (its side effect was undone) must run again on retry —
        // otherwise a retried run would finish without ever re-doing
        // the undone step (for example, the leave balance would never
        // be deducted again after a retry).
        $completed = false;

        foreach ($run->logs()->where('step_key', $step->step_key)->orderBy('id')->get() as $log) {
            if ($log->status === 'completed') {
                $completed = true;
            } elseif ($log->status === 'compensated') {
                $completed = false;
            }
        }

        return $completed;
    }

    protected function log(WorkflowRun $run, ?string $stepKey, ?int $stage, string $status, ?string $message): WorkflowRunLog
    {
        return WorkflowRunLog::create([
            'run_id' => $run->id,
            'step_key' => $stepKey,
            'stage' => $stage,
            'status' => $status,
            'message' => $message,
        ]);
    }

    /** Normalise approver definitions into [{type, id?, email?}]. */
    protected function approverIdentities(array $approvers): array
    {
        if (isset($approvers['type'])) {
            return [$approvers];
        }

        return $approvers;
    }

    /** Split a subject into (type, id, data array). */
    protected function subjectParts(Model|array $subject): array
    {
        if (is_array($subject)) {
            return [null, null, $subject];
        }

        return [get_class($subject), $subject->getKey(), $subject->attributesToArray()];
    }
}
