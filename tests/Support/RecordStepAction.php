<?php

namespace Matrich\Workflow\Tests\Support;

use Matrich\Workflow\Actions\Action;
use Matrich\Workflow\Actions\ActionResult;
use Matrich\Workflow\Models\WorkflowRun;

/**
 * Test-only Action: records that it ran, and that it was undone.
 *
 * handle() appends "ran:<name>" to subject_data['order']; compensate()
 * appends "undid:<name>". The step's config carries the name, so one
 * class can play several steps. Used to prove compensation runs in
 * REVERSE order (see CompensationTest).
 */
class RecordStepAction extends Action
{
    public function handle(WorkflowRun $run, array $config): ActionResult
    {
        $this->record($run, 'ran:'.($config['name'] ?? 'step'));

        return ActionResult::ok('Recorded step '.($config['name'] ?? 'step').'.');
    }

    public function compensate(WorkflowRun $run, array $config): void
    {
        $this->record($run, 'undid:'.($config['name'] ?? 'step'));
    }

    protected function record(WorkflowRun $run, string $entry): void
    {
        $data = $run->fresh()->subject_data ?? [];
        $data['order'] = array_merge($data['order'] ?? [], [$entry]);
        $run->fresh()->update(['subject_data' => $data]);
    }
}
