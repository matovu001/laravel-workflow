{{-- Shared form for create + edit. Expects: $definition, $stepKeys, $steps (form-flattened rows) --}}
@php
    $input = 'mt-1 w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-zinc-900 focus:outline-none focus:ring-1 focus:ring-zinc-900';
    $label = 'block text-sm font-medium text-zinc-700';
    $rows = old('steps', $steps);
    if (empty($rows)) {
        $rows = [['step_key' => $stepKeys[0] ?? '', 'stage' => 1, 'sort_order' => 1, 'parallel_group' => '', 'approval_strategy' => 'all',
            'approver_type' => 'none', 'approver_value' => '', 'rule_field' => '', 'rule_operator' => '', 'rule_value' => '',
            'compensates' => '', 'is_active' => 1]];
    }
@endphp

<div class="space-y-5 rounded-xl border border-zinc-200 bg-white p-6 shadow-sm">
    <div class="grid gap-5 sm:grid-cols-3">
        <div>
            <label class="{{ $label }}">Slug
                <input name="slug" class="{{ $input }}" value="{{ old('slug', $definition->slug) }}" placeholder="leave-approval" required>
            </label>
            <p class="mt-1 text-xs text-zinc-500">Lowercase letters, numbers and dashes. You start a workflow by this slug.</p>
        </div>
        <div>
            <label class="{{ $label }}">Name
                <input name="name" class="{{ $input }}" value="{{ old('name', $definition->name) }}" placeholder="Leave Approval" required>
            </label>
        </div>
        <div>
            <label class="{{ $label }}">Version
                <input name="version" type="number" min="1" class="{{ $input }}" value="{{ old('version', $definition->version) }}" required>
            </label>
        </div>
    </div>
    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $definition->is_active)) class="rounded border-zinc-300">
        Active (the engine only starts active definitions)
    </label>
</div>

<h2 class="mb-3 mt-8 text-lg font-semibold">Steps</h2>
<p class="mb-3 text-sm text-zinc-500">One row per step. Order = stage, then sort order. A step key must be registered in <code>config/workflow.php</code> — the dropdown only lists registered keys.</p>

<div id="step-rows" class="space-y-4">
@foreach ($rows as $i => $step)
    <div class="step-row rounded-xl border border-zinc-200 bg-white p-5 shadow-sm">
        <div class="mb-4 flex items-center justify-between">
            <span class="text-sm font-semibold">Step {{ $i + 1 }}</span>
            <button type="button" class="remove-step rounded-md border border-red-300 px-2.5 py-1 text-xs text-red-700 hover:bg-red-50">Remove</button>
        </div>
        <div class="grid gap-4 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <label class="{{ $label }}">Step key
                    <select name="steps[{{ $i }}][step_key]" class="{{ $input }}">
                        @foreach ($stepKeys as $key)
                            <option value="{{ $key }}" @selected(($step['step_key'] ?? '') === $key)>{{ $key }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div>
                <label class="{{ $label }}">Stage
                    <input name="steps[{{ $i }}][stage]" type="number" min="1" class="{{ $input }}" value="{{ $step['stage'] ?? 1 }}" required>
                </label>
            </div>
            <div>
                <label class="{{ $label }}">Sort order
                    <input name="steps[{{ $i }}][sort_order]" type="number" min="0" class="{{ $input }}" value="{{ $step['sort_order'] ?? 1 }}">
                </label>
            </div>
            <div>
                <label class="{{ $label }}">Approver type
                    <select name="steps[{{ $i }}][approver_type]" class="{{ $input }}">
                        @foreach (['none', 'role', 'user', 'external'] as $type)
                            <option value="{{ $type }}" @selected(($step['approver_type'] ?? 'none') === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </label>
                <p class="mt-1 text-xs text-zinc-500">“none” = the step runs automatically, no pause.</p>
            </div>
            <div>
                <label class="{{ $label }}">Approver value
                    <input name="steps[{{ $i }}][approver_value]" class="{{ $input }}" value="{{ $step['approver_value'] ?? '' }}" placeholder="manager / 2 / a@b.com">
                </label>
                <p class="mt-1 text-xs text-zinc-500">Role name, user id, or email — matching the type.</p>
            </div>
            <div>
                <label class="{{ $label }}">Parallel group
                    <input name="steps[{{ $i }}][parallel_group]" class="{{ $input }}" value="{{ $step['parallel_group'] ?? '' }}" placeholder="(optional)">
                </label>
            </div>
            <div>
                <label class="{{ $label }}">Approval strategy
                    <select name="steps[{{ $i }}][approval_strategy]" class="{{ $input }}">
                        @foreach (['all', 'any', 'majority'] as $strategy)
                            <option value="{{ $strategy }}" @selected(($step['approval_strategy'] ?? 'all') === $strategy)>{{ $strategy }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div>
                <label class="{{ $label }}">Rule field
                    <input name="steps[{{ $i }}][rule_field]" class="{{ $input }}" value="{{ $step['rule_field'] ?? '' }}" placeholder="days (optional)">
                </label>
            </div>
            <div>
                <label class="{{ $label }}">Rule operator
                    <select name="steps[{{ $i }}][rule_operator]" class="{{ $input }}">
                        <option value="">(no rule)</option>
                        @foreach (['=', '!=', '>', '>=', '<', '<=', 'in', 'not_in', 'contains'] as $op)
                            <option value="{{ $op }}" @selected(($step['rule_operator'] ?? '') === $op)>{{ $op }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div>
                <label class="{{ $label }}">Rule value
                    <input name="steps[{{ $i }}][rule_value]" class="{{ $input }}" value="{{ $step['rule_value'] ?? '' }}" placeholder="5">
                </label>
                <p class="mt-1 text-xs text-zinc-500">The step is skipped unless subject field matches.</p>
            </div>
            <div>
                <label class="{{ $label }}">Compensates (step key)
                    <input name="steps[{{ $i }}][compensates]" class="{{ $input }}" value="{{ $step['compensates'] ?? '' }}" placeholder="(optional)">
                </label>
            </div>
        </div>
        <label class="mt-4 flex items-center gap-2 text-sm">
            <input type="hidden" name="steps[{{ $i }}][is_active]" value="0">
            <input type="checkbox" name="steps[{{ $i }}][is_active]" value="1" @checked($step['is_active'] ?? true) class="rounded border-zinc-300">
            Step active
        </label>
    </div>
@endforeach
</div>

<div class="mt-4 flex gap-3">
    <button type="button" id="add-step" class="rounded-lg border border-zinc-300 bg-white px-4 py-2 text-sm font-medium hover:bg-zinc-100">+ Add step</button>
    <button class="rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700">Save workflow</button>
</div>

<script>
    // Clone the first step row for "Add step", renumbering its field names.
    document.getElementById('add-step').addEventListener('click', function () {
        const rows = document.getElementById('step-rows');
        const clone = rows.querySelector('.step-row').cloneNode(true);
        const index = rows.querySelectorAll('.step-row').length;
        clone.querySelectorAll('[name]').forEach(function (el) {
            el.name = el.name.replace(/steps\[\d+\]/, 'steps[' + index + ']');
            if (el.type !== 'checkbox' && el.type !== 'hidden') el.value = el.tagName === 'SELECT' ? el.options[0].value : '';
        });
        clone.querySelector('span').textContent = 'Step ' + (index + 1);
        rows.appendChild(clone);
    });
    document.getElementById('step-rows').addEventListener('click', function (e) {
        if (!e.target.classList.contains('remove-step')) return;
        const rows = document.querySelectorAll('.step-row');
        if (rows.length > 1) e.target.closest('.step-row').remove();
    });
</script>
