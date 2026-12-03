<?php

namespace Matrich\Workflow\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Matrich\Workflow\Models\WorkflowDefinition;
use Matrich\Workflow\Services\StepRegistry;

/**
 * The Workflow Builder UI: list, create, edit, activate/deactivate,
 * duplicate-as-new-version and delete workflow definitions + steps.
 *
 * Steps are submitted as one `steps[]` array from the form. Two fields
 * the form splits into pieces are rebuilt here:
 *  - approvers: (approver_type + approver_value) -> ['type' => ..., 'role'|'id'|'email' => ...] or null
 *  - rule:      (rule_field + rule_operator + rule_value) -> ['field' => ..., 'operator' => ..., 'value' => ...] or null
 */
class WorkflowDefinitionUiController extends Controller
{
    public function __construct(protected StepRegistry $registry)
    {
    }

    public function index(): View
    {
        $definitions = WorkflowDefinition::withCount('steps')
            ->orderBy('slug')->orderByDesc('version')->get();

        return view('workflow::definitions.index', compact('definitions'));
    }

    public function create(): View
    {
        $definition = new WorkflowDefinition(['version' => 1, 'is_active' => true]);

        return view('workflow::definitions.create', [
            'definition' => $definition,
            'stepKeys' => array_keys($this->registry->all()),
            'steps' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateDefinition($request);

        DB::transaction(function () use ($data) {
            $definition = WorkflowDefinition::create($this->definitionAttributes($data));
            $this->syncSteps($definition, $data['steps'] ?? []);
        });

        return redirect()->route('workflow.ui.index')
            ->with('success', "Workflow '{$data['slug']}' created.");
    }

    public function edit(WorkflowDefinition $definition): View
    {
        $definition->load('steps');

        return view('workflow::definitions.edit', [
            'definition' => $definition,
            'stepKeys' => array_keys($this->registry->all()),
            'steps' => $definition->steps->map(fn ($s) => $this->stepForForm($s))->all(),
        ]);
    }

    public function update(Request $request, WorkflowDefinition $definition): RedirectResponse
    {
        $data = $this->validateDefinition($request, $definition);

        DB::transaction(function () use ($data, $definition) {
            $definition->update($this->definitionAttributes($data));
            $definition->steps()->delete();
            $this->syncSteps($definition, $data['steps'] ?? []);
        });

        return redirect()->route('workflow.ui.index')
            ->with('success', "Workflow '{$definition->slug}' updated.");
    }

    public function destroy(WorkflowDefinition $definition): RedirectResponse
    {
        // Delete the steps explicitly, then the definition. The schema also
        // has a foreign-key cascade, but that only fires when the database
        // enforces foreign keys (SQLite needs the pragma switched on, and
        // not every connection does) — doing it here works everywhere.
        $definition->steps()->delete();
        $definition->delete();

        return redirect()->route('workflow.ui.index')
            ->with('success', "Workflow '{$definition->slug}' v{$definition->version} deleted.");
    }

    /** Activate / deactivate without editing — the engine only starts active definitions. */
    public function toggle(WorkflowDefinition $definition): RedirectResponse
    {
        $definition->update(['is_active' => ! $definition->is_active]);

        return back()->with('success', "Workflow '{$definition->slug}' is now ".($definition->is_active ? 'active' : 'inactive').'.');
    }

    /**
     * Copy this definition + its steps as version+1 and deactivate the old
     * version — the safe way to change a workflow that already has runs
     * (runs keep the version they started with).
     */
    public function duplicate(WorkflowDefinition $definition): RedirectResponse
    {
        DB::transaction(function () use ($definition) {
            $copy = $definition->replicate();
            $copy->version = ((int) WorkflowDefinition::where('slug', $definition->slug)->max('version')) + 1;
            $copy->is_active = true;
            $copy->save();

            foreach ($definition->steps as $step) {
                $copy->steps()->create($step->only([
                    'step_key', 'stage', 'sort_order', 'parallel_group', 'approval_strategy',
                    'approvers', 'rule', 'config', 'is_active', 'compensates',
                ]));
            }

            $definition->update(['is_active' => false]);
        });

        return redirect()->route('workflow.ui.index')
            ->with('success', "Workflow '{$definition->slug}' copied as a new version; the old version is inactive.");
    }

    // ------------------------------------------------------------------

    protected function validateDefinition(Request $request, ?WorkflowDefinition $existing = null): array
    {
        $stepKeys = array_keys($this->registry->all());

        return $request->validate([
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9\-]+$/'],
            'name' => ['required', 'string', 'max:255'],
            'version' => [
                'required', 'integer', 'min:1',
                // slug + version must be unique (the table has the same unique key)
                Rule::unique('workflow_definitions', 'version')
                    ->where('slug', $request->input('slug'))
                    ->ignore($existing?->id),
            ],
            'is_active' => ['nullable', 'boolean'],
            'steps' => ['required', 'array', 'min:1'],
            'steps.*.step_key' => ['required', Rule::in($stepKeys)],
            'steps.*.stage' => ['required', 'integer', 'min:1'],
            'steps.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'steps.*.parallel_group' => ['nullable', 'string', 'max:255'],
            'steps.*.approval_strategy' => ['nullable', Rule::in(['all', 'any', 'majority'])],
            'steps.*.approver_type' => ['nullable', Rule::in(['none', 'role', 'user', 'external'])],
            'steps.*.approver_value' => ['nullable', 'string', 'max:255'],
            'steps.*.rule_field' => ['nullable', 'string', 'max:255'],
            'steps.*.rule_operator' => ['nullable', Rule::in(['=', '!=', '>', '>=', '<', '<=', 'in', 'not_in', 'contains'])],
            'steps.*.rule_value' => ['nullable', 'string', 'max:255'],
            'steps.*.compensates' => ['nullable', 'string', 'max:255'],
            'steps.*.is_active' => ['nullable', 'boolean'],
        ]);
    }

    protected function definitionAttributes(array $data): array
    {
        return [
            'slug' => $data['slug'],
            'name' => $data['name'],
            'version' => $data['version'],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];
    }

    protected function syncSteps(WorkflowDefinition $definition, array $steps): void
    {
        foreach ($steps as $step) {
            $definition->steps()->create([
                'step_key' => $step['step_key'],
                'stage' => $step['stage'],
                'sort_order' => $step['sort_order'] ?? 1,
                'parallel_group' => $step['parallel_group'] ?? null,
                'approval_strategy' => $step['approval_strategy'] ?? 'all',
                'approvers' => $this->buildApprovers($step),
                'rule' => $this->buildRule($step),
                'is_active' => (bool) ($step['is_active'] ?? false),
                'compensates' => $step['compensates'] ?? null,
            ]);
        }
    }

    protected function buildApprovers(array $step): ?array
    {
        $type = $step['approver_type'] ?? 'none';
        $value = $step['approver_value'] ?? null;

        if ($type === 'none' || $type === null || $value === null || $value === '') {
            return null;
        }

        return match ($type) {
            'role' => ['type' => 'role', 'role' => $value],
            'user' => ['type' => 'user', 'id' => is_numeric($value) ? (int) $value : $value],
            'external' => ['type' => 'external', 'email' => $value],
            default => null,
        };
    }

    protected function buildRule(array $step): ?array
    {
        if (empty($step['rule_field']) || empty($step['rule_operator'])) {
            return null;
        }

        $value = $step['rule_value'] ?? null;

        return [
            'field' => $step['rule_field'],
            'operator' => $step['rule_operator'],
            'value' => is_numeric($value) ? ($value + 0) : $value,
        ];
    }

    /** Flatten a stored step back into the form's split fields. */
    protected function stepForForm($step): array
    {
        $approvers = $step->approvers ?? [];
        $rule = $step->rule ?? [];

        return [
            'step_key' => $step->step_key,
            'stage' => $step->stage,
            'sort_order' => $step->sort_order,
            'parallel_group' => $step->parallel_group,
            'approval_strategy' => $step->approval_strategy ?? 'all',
            'approver_type' => $approvers['type'] ?? 'none',
            'approver_value' => $approvers['role'] ?? $approvers['email'] ?? $approvers['id'] ?? '',
            'rule_field' => $rule['field'] ?? '',
            'rule_operator' => $rule['operator'] ?? '',
            'rule_value' => isset($rule['value']) ? (string) $rule['value'] : '',
            'compensates' => $step->compensates,
            'is_active' => $step->is_active,
        ];
    }
}
