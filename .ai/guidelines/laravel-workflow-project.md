# laravel-workflow package — project guidelines for AI agents

These are the package's own rules, layered on top of the Laravel Boost
guidelines (https://laravel.com/docs/13.x/ai). When they conflict with a
generic guideline, these win.

## The package

`matovu001/laravel-workflow` — a reusable, database-configurable
workflow engine for Laravel: sequential and parallel steps, internal
approvers, external approvers via signed expiring links, a rule engine
on any subject field, the Action pattern, and queued Jobs.
Namespace: `Matrich\Workflow`. Supports Laravel 12 and 13; CI runs
PHP 8.3.

## Non-negotiable rules

- **Workflows stay database-configurable.** Definitions and steps live
  in the database and are editable without a code change. Never add a
  feature that only works hardcoded.
- **Public API stability.** The package is public and used by other
  projects (the ASOU fee-advance system builds on it). Do not rename or
  change the signature of public classes/methods without flagging it as
  a breaking change for a major version.
- **Side-effect steps must be idempotent** and safe to retry; Jobs use
  retries with backoff; compensation runs in reverse order.

## Working rules (standing instructions from Richard)

- **Every feature gets Pest tests** (`it('...')` style) **and a
  documentation update** (README) — no exceptions.
- **Work on `dev`.** `main` changes only through a pull request that
  Richard approves in chat. Never push to `main` directly, and never
  merge a PR without his explicit approval.
- **Treat generated code as a draft:** run the tests, review the diff,
  and say plainly what was verified and what was not.
- Explain changes in plain, beginner-friendly English — Richard is
  learning the system he is building.
