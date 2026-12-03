# Workflow Builder UI

Yes — the UI lives **in the package**, so every app that installs
`matovu001/laravel-workflow` gets the same builder. It is Blade + Tailwind
(not Inertia): a package cannot assume the host app's frontend stack, and
Blade works in an Inertia app, a Livewire app, or a plain Blade app alike.

## Enable it

In the host app's `config/workflow.php` (publish the config first if you
have not):

```php
'ui' => [
    'enabled' => env('WORKFLOW_UI_ENABLED', false),
    'path' => env('WORKFLOW_UI_PATH', 'workflow-ui'),
    'middleware' => ['web', 'auth'],
],
```

Or simply set `WORKFLOW_UI_ENABLED=true` in `.env`. Then open
`http://your-app/workflow-ui`.

**Security:** keep `auth` in the middleware and add your own admin/role
middleware in a real app — anyone who can reach this UI can change how
every workflow routes.

## What you can do

- **List** every definition: slug, version, step count, active/inactive.
- **Create** a workflow: slug, name, version, active flag, and one row
  per step (add/remove rows in the browser).
- **Edit** a workflow and its steps.
- **Activate / deactivate** with one click — the engine only starts
  active definitions.
- **New version** — copies a definition + its steps as version+1 and
  deactivates the old version. This is the safe way to change a workflow
  that already has runs: runs keep the version they started with.
- **Delete** a definition (its steps are deleted by cascade).

## The step form

Each step row is exactly the `workflow_definition_steps` columns:

| Field | Meaning |
|---|---|
| Step key | Dropdown of the keys registered in `config/workflow.php` `steps` — an unregistered key can never be saved, so the UI cannot create a step the engine cannot run |
| Stage / sort order | When the step runs |
| Approver type + value | `none` (runs automatically), `role` (value = role name), `user` (value = user id), `external` (value = email). The controller rebuilds the stored `approvers` array from these two fields |
| Parallel group + strategy | Steps sharing a group run in parallel; strategy `all` / `any` / `majority` |
| Rule field / operator / value | The step is skipped unless the subject data matches, e.g. `days > 5`. Numeric values are stored as numbers |
| Compensates | Step key that undoes this step on failure |
| Active | Turn a step off without deleting it |

## Can it use React Flow instead?

Yes — but that layer belongs in the **host app**, not the package. React
Flow (`@xyflow/react`) is a React library; the package cannot assume the
host app uses React at all (that's why the built-in UI is Blade). The
package's job is the data model and validation; any frontend — Blade
forms, React Flow, a mobile app — just writes `workflow_definitions` +
`workflow_definition_steps` rows.

The mapping is natural:

| React Flow | Workflow definition |
|---|---|
| Node | One step (`step_key` + settings in the node's data) |
| Edge A → B | B runs after A |
| Stage | Computed on save: a node with no incoming edge is stage 1; every other node is 1 + the highest stage among its predecessors |
| Nodes side by side at the same stage | Parallel steps (give them a shared `parallel_group`) |
| Clicking a node | A properties panel edits that step's approver / rule / strategy |

A working example lives in the companion Inertia app
(`laravel-workflow-inertia-app`): `WorkflowBuilderController` +
`resources/js/pages/workflow/builder.tsx`. It loads a saved workflow as a
graph, lets you drag in steps from the registered step keys, and saves
through a normal Inertia POST — React Flow's own `useNodesState` /
`useEdgesState` manage the drag state, so no extra state library is
needed there either.

### Optional, React-only, auto-detected, and it asks first

The React Flow builder is packaged as **stubs + an install command**, so
it only ever lands in React apps:

```bash
php artisan workflow:install-react-builder
```

How it behaves:

1. **Auto-detect.** It reads the app's `package.json`
   (`Matrich\Workflow\Support\ReactAppDetector`): the builder is offered
   only when `react` **and** `@inertiajs/react` are among the
   dependencies and `resources/js` exists.
2. **Ask.** In a React app it asks "Install the optional React Flow
   workflow builder into this app?" — nothing is copied unless you say
   yes (`--yes` skips the prompt for scripts).
3. **Install.** It copies three stubs into YOUR app —
   `app/Http/Controllers/WorkflowBuilderController.php`,
   `resources/js/pages/workflow/builder.tsx`,
   `routes/workflow-builder.php` — and adds one marked require line to
   `routes/web.php` (idempotent; existing files are never overwritten
   without `--force`). It then prints the last step:
   `npm install @xyflow/react`.
4. **Non-React apps:** the command detects no React, reports that, and
   changes nothing — even with `--yes`.

One honest limit: a Composer package **cannot** prompt during
`composer require` (packages run no interactive code then), so the
"ask" happens when you run this command — the same pattern as
`breeze:install` and friends.

## The Livewire alternative

Livewire apps don't need a node-graph library — and for this engine a
node graph is not even the best shape. The engine thinks in **stages**,
so the Livewire builder is a **stage board** (think Kanban):

- Each **column is a stage**; cards in the same column run in parallel;
  card order inside a column is `sort_order`.
- Drag cards between columns with **SortableJS** (a small framework-free
  JS library Livewire apps commonly load anyway), or use the arrow
  buttons on each card — both call the same component methods
  (`moveStage`, `moveOrder`, `reorderSteps`). All state lives in the
  Livewire component on the server; the JS only assists the drag.
- Clicking a card opens its approver/rule settings, bound with
  `wire:model` into the component's step array. Saving validates against
  the StepRegistry and writes the same definition + step rows as every
  other UI.

Same opt-in pattern as React, different evidence: Livewire is a PHP
dependency, so detection reads **composer.json** (the React detector
reads package.json):

```bash
php artisan workflow:install-livewire-builder   # detects livewire/livewire, asks, installs
```

It copies `app/Livewire/WorkflowBuilder.php`,
`resources/views/livewire/workflow-builder.blade.php` and
`routes/workflow-builder-livewire.php` into the host app and wires the
routes the same idempotent way. The page renders inside the app's own
Livewire layout (config `livewire.layout`). Non-Livewire apps get
nothing. (Other graph libraries — Drawflow, Rete.js — can bridge to
Livewire the same way SortableJS does, via JS events into component
methods, if you ever want true free-form nodes in a Livewire app.)

## Customising the views

```bash
php artisan vendor:publish --tag=workflow-views
```

Views land in `resources/views/vendor/workflow/` and yours win over the
package's. The package layout uses the Tailwind Play CDN so the UI works
with zero build step; after publishing, swap the CDN script in
`layout.blade.php` for your app's compiled Tailwind build for production.
