# Changelog

All notable changes to `matovu001/laravel-workflow` will be documented here.

## Unreleased

- **Laravel 13 only** (Richard, 2026-12-03): dropped Laravel 12 — `illuminate/*` now `^13.0`, Orchestra Testbench `^11.0`, PHP `^8.3` (Laravel 13's own minimum). CI already runs Laravel 13 only. Apps on Laravel 12 should stay on the v0.1.x tags.

- PHP 8.4 everywhere (Richard, 2026-12-03): composer.json now requires php ^8.4 (was ^8.3) and CI runs PHP 8.4, matching the local development setup. Laravel stays 13-only.
- Fix Workflow Builder UI delete: the controller now deletes a definition's steps explicitly instead of relying on the foreign-key cascade (SQLite connections without the foreign-keys pragma never cascaded, leaving orphan steps). Also fixed PHP 8.4 implicit-nullable deprecations in two test helpers. Verified locally: full suite green (141 passed).
- Fix Workflow Builder UI in apps/tests whose UI middleware omits the `web` group: the UI routes now add `SubstituteBindings` explicitly, so `{definition}` route model binding always resolves (without it, update failed with "The version has already been taken", duplicate inserted a null slug, and toggle/delete silently acted on an empty model — CI runs #10/#11, 6 WorkflowUiTest failures). The layout also no longer assumes the `$errors` view variable exists.

- Optional React Flow builder for React + Inertia apps: `workflow:install-react-builder` command auto-detects React from the host app's `package.json` (`Support\ReactAppDetector`), asks for confirmation, then copies the builder stubs (controller, `builder.tsx`, routes) into the app and wires the routes. Non-React apps are untouched.
- Optional Livewire builder: `workflow:install-livewire-builder` command auto-detects `livewire/livewire` from the host app's `composer.json` (`Support\LivewireAppDetector`), asks for confirmation, then copies a stage-board builder (Livewire component + Blade view using SortableJS for drag-and-drop, arrow buttons as fallback) and routes into the app. Non-Livewire apps are untouched.

- Workflow Builder UI (in the package, Blade + Tailwind, publishable views): list/create/edit/delete workflow definitions and steps in the browser, activate/deactivate, and duplicate-as-new-version. Disabled by default; enable with `workflow.ui.enabled` (or `WORKFLOW_UI_ENABLED=true`), served at `/workflow-ui` behind configurable middleware (`['web', 'auth']` by default). The step form only allows step keys registered in the StepRegistry, and rebuilds the stored `approvers` / `rule` arrays from simple form fields. See `docs/workflow-ui.md`. Covered by `tests/Feature/WorkflowUiTest.php`.
- Bug fix: `ExampleWorkflowsSeeder` was not autoloadable (its file lives in `database/seeders/` but `composer.json` only autoloaded `src/`), so `db:seed --class=...ExampleWorkflowsSeeder` failed in consuming apps with "Target class does not exist". Added the PSR-4 mapping for `database/seeders/`; regression test in `tests/Feature/SeederTest.php`.
- Laravel 13 support: `illuminate/*` widened to `^12.0|^13.0`, so the same release works on Laravel 12 and 13. Dev toolchain widened to match — Orchestra Testbench `^10.0|^11.0`, Pest `^3.0|^4.0`, `pest-plugin-laravel` `^3.0|^4.0`, PHPUnit `^11.0|^12.0`. PHP stays `^8.2`; Laravel 13 itself requires PHP 8.3+, so Composer enforces 8.3 transitively when Laravel 13 is resolved. No package code needed changing for Laravel 13 (audited against the official 12→13 upgrade guide: no CSRF middleware, cache store, queue driver, dispatcher, `JobAttempted`/`QueueBusy` listener, `upsert`, global-scope, or model-boot code in the package). CI now runs the Pest suite on a matrix: PHP 8.2 + Laravel 12, and PHP 8.3/8.4 + Laravel 12 and 13.
- Namespace changed from `Matovu\Workflow` to `Matrich\Workflow` (all classes, config, tests and docs). Package name stays `matovu001/laravel-workflow`.
- GitHub Actions CI (`.github/workflows/tests.yml`): runs `composer install` and `vendor/bin/pest` on PHP 8.2 on every push to `main` and every pull request, so the Pest suite is proven on GitHub.
- Fixed (found by CI run #3): compensation ran in forward order, not reverse — the `logs()` relation's ascending `orderBy('id')` defeated `compensate()`'s `orderByDesc('id')`; it now uses `reorder()` first. Fixed two tests that re-used one query builder across several `->where()->exists()` assertions (the conditions accumulate, so only the first could ever match) — they now fetch the logs once as a collection. Fixed the 3-day leave test, which checked the HR skip before the manager had approved — a later stage's rule is only evaluated when the run reaches that stage.
- Pest test suite: all tests rewritten in Pest style (`it('...')` with `expect()`), plus new coverage for parallel `majority`, rule routing by every subject field, external tokens over HTTP (signed link, tampered signature, expired, unknown), retry, audit log order, every event, definition versioning, config defaults, and the queued Jobs. Run with `vendor/bin/pest` (or `composer test`).
- Bug fix: role-based internal approvals could never be approved — approval rows were stored with `approver_type = 'role'`, but the engine only looked for `'user'` rows, so every `approve()` on a role step threw. A user can now claim a role row, and the row records who decided.
- Bug fix: a failed run was left with status `compensated` instead of `failed` (compensation overwrote the failed status), so `retry()` — which only accepts failed runs — could never be used. `fail()` now compensates first, then marks the run `failed`.
- Bug fix: on retry, a step that had been compensated was skipped as "already completed", so a retried run finished without re-doing the undone step. A compensated step now runs again on retry, and compensation never undoes the same completion twice.

## 0.1.0 — 2026-11-28

- Initial release.
- Database-configurable workflow definitions and steps (`workflow_definitions`, `workflow_definition_steps`).
- Sequential and parallel steps (parallel groups, approval strategies `all`, `any`, `majority`).
- Internal approvals (by user / role) and external approvals (signed, expiring email link, no login).
- Rule engine: conditions on any subject field (`=`, `!=`, `>`, `>=`, `<`, `<=`, `in`, `not_in`, `contains`) with AND/OR groups; non-matching steps are skipped and logged.
- Action pattern: every step is a single-purpose invokable Action class, registered in `StepRegistry`.
- Queued Jobs for long-running work (`RunStepJob`, `NotifyApproverJob`, `SendExternalApprovalJob`) with retries and backoff.
- Idempotent side-effect steps, compensation in reverse, audit log after every step, and events for every lifecycle change.
- Example workflows seeded: leave approval, expense approval, money approval.
- Full documentation in `docs/`.
