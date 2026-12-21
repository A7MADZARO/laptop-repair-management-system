# Phase 3 — Agile Implementation, System Integration and Testing
Laptop Repair Shop Management System | Track B
Team: Ahmad Al-Zaro (231216), Taqi Abu Sarhan (231220), Muthanna Al-Namoura (237574).

## Integration history

This page preserves the original Phase 3 work breakdown. The [current repository](https://github.com/A7MADZARO/laptop-repair-management-system) contains the integrated application. The [original Phase 2 commit](https://github.com/taqio0/laptop-repair-shop-system/commit/c21fdeee597a5a77aecf5d8043c7338cdebbfd37) and [design notes](phase-2-baseline.md) remain historical references.

The entries below identify the early implementation branches. Some changes reached main through later integration PRs. See [the backend integration](https://github.com/A7MADZARO/laptop-repair-management-system/pull/47), [backend fixes](https://github.com/A7MADZARO/laptop-repair-management-system/pull/54), [report corrections](https://github.com/A7MADZARO/laptop-repair-management-system/pull/70) and [browser acceptance suite](../deploy/qa/README.md).

## Original implementation branches
- PRs #1–2: Laravel, Docker configuration, 13 domain tables, Eloquent models and seed data.
- PR #3: Sanctum authentication and role middleware.
- PR #4: repair workflow and State/Observer foundations.
- PRs #5–7: inventory, billing, reports and user management.
- PR #8: React live API interface with partial bilingual support.
- PR #9: automated tests and CI.
- PRs #10–12: notifications, employee activation and PDF exports.
- PR #13: integration-test bootstrap correction.
- PR #16: live registration, technician item entry, payment and cancellation validation.
- Management UI branch feature/SCRUM-24-management-ui: customer, employee, catalog and settings forms.
- PR #17: repair lifecycle integration test.

## Architecture and patterns

See [the runtime architecture](architecture.md) for request handling, scoped access, stock transactions, State classes, event listeners and scheduled mail delivery.

## Testing and Agile evidence

[CI run 29](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/47444334832) is a Phase 3 checkpoint covering authentication, transitions, catalog changes, invoice handling and the frontend build. PRs 13 through 15 addressed Laravel bootstrap, runtime directories and Mockery issues.

The later [demonstration guide](defense.md) includes a dated test baseline, Jira snapshot and commands to refresh contribution data. Review the [test suite](../backend/tests), [browser scenarios](../deploy/qa) and latest successful main run before recording final results. A route count alone does not establish acceptance of all requirements.

## Release checks

Use the [deployment guide](phase4.md) to verify the deployed revision and public documentation. Record live SMTP delivery, scheduler operation, recovery evidence and limitations separately from local checks. Keep test credentials, private data and raw database backups out of the submission.
