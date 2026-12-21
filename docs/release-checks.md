# Release verification record

## Release decision

**Draft.** The clean checkout and recovery exercise passed. External receipt, production backup coverage and the stock decision remain open. The deployed system is on the reviewed main branch, not this draft. Dates and times below use UTC on 21 December 2026.

## SCRUM-23 · Clean builds and source checks

The [clean setup](setup.md) uses locked npm dependencies in the repository root and frontend and Composer's PHP 8.3 lock. Production installs no development PHP packages. The production image contains the locked Swagger UI assets. Keep the [local example](../.env.example) separate from the [deployment configuration](phase4.md).

| Revision and evidence | Observation |
| --- | --- |
| [Synced draft `ad30c618bb5039f846ee8713be5cd245dc2ba225`](https://github.com/A7MADZARO/laptop-repair-management-system/commit/ad30c618bb5039f846ee8713be5cd245dc2ba225) · [CI](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50703719626) · [Compose](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50703719632) | Fresh runners built the frontend and production image and ran the OpenAPI and browser smoke checks. PHPUnit passed 39 tests with 971 assertions on isolated MySQL with SMTP tests enabled. |
| [Source checks](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50703719626/job/156458274322) | Biome checked 22 JS, JSX and module files with 12 rules. PHP parsed all tracked PHP files. On a disposable Git branch the formatting gate rejected both malformed JSX and PHP fixtures. |
| [Release tool check](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50703992049/job/156459133204) · [runner revision](https://github.com/A7MADZARO/laptop-repair-management-system/commit/de7b5e9b89796337e9b5714e7e70589e3350817a) | The npm CLI installer pulled a vulnerable archive dependency. Removed it from the final dependency set. The replacement downloaded Railway 4.68.0 from its official release, verified the artifact SHA-256 and checked the CLI version and both deployment flags. The resulting root npm audit reported zero findings. No project token or deployment was used for this check. |

[CI](../.github/workflows/ci.yml) compares the checked-out PR merge with its actual first parent. This avoids attributing concurrent main changes to a stale event base. Pushes use the preceding revision. Prettier and Pint (PSR-12) format temporary copies. New files are checked in full and existing files are checked where formatter changes overlap edited lines. Blade templates are excluded from Pint. The legacy application has not been reformatted. Reproduce the check after the locked installs with `python3 deploy/check-format.py "$(git merge-base origin/main HEAD)"` and `bash deploy/test-format.sh`. These checks examine committed changes.

The [locked CI run](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50704097131) at [`15b52b9e640c99a3de050012a8c889ed564eba8c`](https://github.com/A7MADZARO/laptop-repair-management-system/commit/15b52b9e640c99a3de050012a8c889ed564eba8c) passed after removing the npm installer. The root audit reported zero findings, 39 tests passed with 971 assertions, and the production image and browser checks succeeded. The [Compose smoke test](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50704097073) passed on the same revision. The deployment step runs only on main. The CLI verification above exercised the binary and flags without deploying this draft.

## SCRUM-28 / SCRUM-39 · Mail and scheduling

- [Isolated delivery](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50703719632/job/156458274183) on `ad30c618bb5039f846ee8713be5cd245dc2ba225`. A synthetic status notification was queued at 00:54:28. The running Compose scheduler recorded sent at 00:55:00 on attempt one. Mailpit recorded the matching recipient and subject at 00:55:00.371. The test did not manually invoke the send command.
- **Production scheduler observed.** Railway service repair, Deploy Logs, revision `0885b10`. The minute job `notifications:send` completed at 00:53 and 00:54. The [schedule](../backend/routes/console.php) also registers daily expiry. The daily production execution was not observed in this window.
- **External SMTP receipt unverified.** An authorized external test address and a way to confirm receipt were not supplied. No live message was sent. A successful scheduler tick or Mailpit capture cannot establish delivery to an external mailbox. Record the UTC receipt and a redacted result after a controlled delivery.

## SCRUM-39 · Backup and recovery

| Scope | Schedule | Retention | Latest successful backup |
| --- | --- | --- | --- |
| Railway production MySQL volume | No volume schedule on this plan | No retained volume backups visible | None listed at approximately 00:50 UTC |
| Disposable Compose MySQL 8.4 | One synthetic logical snapshot per Docker smoke run | Destroyed at job cleanup, never uploaded | 00:55:13 UTC in the [recovery job](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50703719632/job/156458274183) |

The [Railway dashboard](https://railway.com/dashboard) under production → MySQL → Backups showed **No Backups** and required Pro to create or schedule backups or enable point-in-time recovery. No plan change was made. External backup arrangements are unknown. Production recovery remains unverified. Before relying on it, the owner needs a supported backup location, a chosen schedule and retention period, a successful snapshot and a restore rehearsal isolated from production.

The [recovery script](../deploy/verify-recovery.sh) restored the disposable snapshot into a separate MySQL container with networking disabled, a distinct credential and separate storage. At 00:55:13 UTC the source and restore matched across 15 tables including migrations and 11 total rows. It compared columns, indexes, foreign keys, exact counts and extended table checksums. An [earlier run](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50703029562/job/156456061790) found a byte difference between two SQL exports. The current test checks the restored objects directly. Only synthetic data was used. No production backup was copied, restored or deleted.

## Installed parts and data model

[Team confirmation requested](https://github.com/A7MADZARO/laptop-repair-management-system/pull/72#issuecomment-7897829121). The following describes the current behavior and does not establish a new policy. The [two regression cases](../backend/tests/Feature/InstalledPartTest.php) start with five units. Installing two leaves three, explicit removal returns the count to five, and reinstalling leaves three. Both staff cancellation after diagnosis and a technician's Unrepairable transition keep the recorded line and stock at three. Later removal returns HTTP 409. The invoice contains only the inspection fee. No production inventory logic changed.

GitHub rendered the [current ERD](diagrams/erd.md) at [`1e035009`](https://github.com/A7MADZARO/laptop-repair-management-system/blob/1e035009c8283263485d56277b229caa89cc03e0/docs/diagrams/erd.md). It documents 14 application tables including Sanctum tokens, the preferred language and the notification status snapshot. The [Phase 2 diagram](diagrams/erd.png) remains intact. [QA coordination](https://github.com/A7MADZARO/laptop-repair-management-system/pull/73#issuecomment-7897828135) leaves coverage reporting and the OpenAPI contract with the QA branch.

## Deployment boundary

- [#75](https://github.com/A7MADZARO/laptop-repair-management-system/pull/75) reached main at [`78e727d4117c4091e37cc9444dba9a6cd3e2339d`](https://github.com/A7MADZARO/laptop-repair-management-system/commit/78e727d4117c4091e37cc9444dba9a6cd3e2339d). [CI and deployment](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50702803464) and [Docker](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50702803476) passed. Readiness matched.
- [#76](https://github.com/A7MADZARO/laptop-repair-management-system/pull/76) reached main at [`0885b10a1609d53147472ba5cfbea22ba5bfd1fa`](https://github.com/A7MADZARO/laptop-repair-management-system/commit/0885b10a1609d53147472ba5cfbea22ba5bfd1fa). [CI and deployment](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50703307610) and [Docker](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50703307614) passed. [Readiness](https://repair-production-a67017b0.up.railway.app/api/v1/ready) matched the full revision. The homepage, health endpoint, Swagger UI and OpenAPI 3.0.3 loaded.
- [#74](https://github.com/A7MADZARO/laptop-repair-management-system/pull/74#pullrequestreview-6433522723) remains separate. The [pre-invoice test](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50702514535/job/156454426590) showed staff and manager edits changing from HTTP 200 to 403.

After the open items are resolved, sync main and obtain an independent review on the tested head. After actual merge, link the final main jobs in a PR comment, verify the live revision and documentation again, and record rollback details if needed. Keep mailboxes, signed links, credentials, raw logs and dumps out of public evidence.
