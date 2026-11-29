# Changelog

All notable changes to `matovu001/laravel-workflow` will be documented here.

## Unreleased

- Laravel 13 support: `illuminate/*` widened to `^12.0|^13.0`, so the same release works on Laravel 12 and 13. Dev toolchain widened to match — Orchestra Testbench `^10.0|^11.0`, Pest `^3.0|^4.0`, `pest-plugin-laravel` `^3.0|^4.0`, PHPUnit `^11.0|^12.0`. PHP stays `^8.2`; Laravel 13 itself requires PHP 8.3+, so Composer enforces 8.3 transitively when Laravel 13 is resolved. No package code needed changing for Laravel 13 (audited against the official 12→13 upgrade guide: no CSRF middleware, cache store, queue driver, dispatcher, `JobAttempted`/`QueueBusy` listener, `upsert`, global-scope, or model-boot code in the package). CI now runs the Pest suite on a matrix: PHP 8.2 + Laravel 12, and PHP 8.3/8.4 + Laravel 12 and 13.
- Namespace changed from `Matovu\Workflow` to `Matrich\Workflow` (all classes, config, tests and docs). Package name stays `matovu001/laravel-workflow`.
- GitHub Actions CI (`.github/workflows/tests.yml`): runs `composer install` and `vendor/bin/pest` on PHP 8.2 on every push to `main` and every pull request, so the Pest suite is proven on GitHub.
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
