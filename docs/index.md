# Documentation — matovu001/laravel-workflow

Start here if you are new. Each page is short, step by step, and shows the exact commands and full code.

1. [Configuration](configuration.md) — install, config file, tables, queues.
2. [Defining workflows](defining-workflows.md) — definitions and steps, in the database or in code.
3. [Rules](rules.md) — route a step on any field: amount, days, qualification, role, department, country.
4. [Approvals](approvals.md) — internal approvals and external approvals by signed email link.
5. [Parallel steps](parallel-steps.md) — parallel groups, `all` / `any` / `majority`.
6. [Actions and Jobs](actions-and-jobs.md) — the Action pattern, and Jobs for long-running work.
7. [Events](events.md) — every event the engine fires, and how to listen.
8. [Examples](examples.md) — leave approval, expense approval, money approval, end to end.
9. [Testing](testing.md) — run the package tests, write your own.

Rule of thumb for the whole package: **the engine never changes**. You add a workflow by adding rows in the database, and you add a step by adding one Action class.
