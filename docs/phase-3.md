# Phase 3 — Agile Implementation, System Integration and Testing
Laptop Repair Shop Management System | Track B
Team: Ahmad Al-Zaro (231216), Taqi Abu Sarhan (231220), Muthanna Al-Namoura (237574).

## Implementation evidence
- PRs #1–2: Laravel, Docker configuration, 13 domain tables, Eloquent models and seed data.
- PR #3: Sanctum authentication and role middleware.
- PR #4: repair workflow and State/Observer foundations.
- PRs #5–7: inventory, billing, reports and user management.
- PR #8: React live API interface with partial bilingual support.
- PR #9: automated tests and CI.
- PRs #10–12: notifications, employee activation and PDF exports.
- PR #13: integration-test bootstrap correction.
All PRs are draft and unmerged at the time of writing.

## Architecture and patterns
React sends JSON requests to Laravel /api/v1. Controllers enforce permissions and coordinate database operations in MySQL. Eloquent models map the Phase 2 entities. OrderState selects concrete state objects to express allowed transitions. OrderStatusChanged decouples status changes from RecordOrderHistory and QueueStatusEmail listeners. Scheduler commands handle expiry and notification delivery.

## Verified testing evidence
CI run 47442343814: dependency installation, PHP syntax checks and React production build passed. Five unit tests passed; three integration tests errored due to unbootstrapped Laravel facades. PR #13 addresses the observed cause. CI run 47442551435 was still running when checked. No claim of passing integration tests or full regression coverage is made.

## Agile evidence
Jira project SCRUM uses four planned sprints. The Phase 2 baseline contains 40 parent-level items and 251 planned story points. These are planned totals, not completed velocity. Feature branches reference Jira keys. Peer approvals, completed ticket counts and actual completed points must be collected from live Jira/GitHub after verification.

## Outstanding acceptance gates
- Verify migrations, seed, authentication, order transitions, stock transactions and invoice flow on MySQL.
- Complete API contract alignment, UI forms, translations and end-to-end browser tests.
- Verify SMTP, scheduler, PDF output and Docker Compose on team machines.
- Expand integration tests to cover complete CRUD and business rules; add mocked dependency tests.
- Obtain genuine peer reviews, merge approved PRs, and update Jira with actual completion evidence.
- Record final CI run, screenshots, completed story points and known limitations before submission.

## Repository
https://github.com/A7MADZARO/laptop-repair-management-system
