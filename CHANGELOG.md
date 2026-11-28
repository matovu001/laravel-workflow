# Changelog

All notable changes to `matovu001/laravel-workflow` will be documented here.

## Unreleased

- Namespace changed from `Matovu\Workflow` to `Matrich\Workflow` (all classes, config, tests and docs). Package name stays `matovu001/laravel-workflow`.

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
