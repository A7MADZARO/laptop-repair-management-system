# QA verification for #73

**22 December 2026 UTC · Draft pending team integration.** Tested [`fdcfb79e02efcef0494823dc2f0169d59567aaf4`](https://github.com/A7MADZARO/laptop-repair-management-system/commit/fdcfb79e02efcef0494823dc2f0169d59567aaf4) after [syncing main](https://github.com/A7MADZARO/laptop-repair-management-system/commit/16b73011801b9dadc922e16119c38bd10219824c) through [#76](https://github.com/A7MADZARO/laptop-repair-management-system/pull/76) and [#75](https://github.com/A7MADZARO/laptop-repair-management-system/pull/75). The [initial checklist](https://github.com/A7MADZARO/laptop-repair-management-system/commit/cd8d68e951c93a61d546f7f8e1cd98a83ac35b15) contained no new tests.

[CI](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/51183559367) and [Docker smoke](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/51183559466) passed for this code revision. The coverage, longer browser journey, layout and integration probes below ran locally. CI does not run those additional checks.

## SCRUM-32 / SCRUM-38 · Regression evidence

| Area | Observed on the tested revision | Executable evidence |
| --- | --- | --- |
| History and notifications | One history row with old/new state, actor and time. The queued row retained its status after a later change. No row for an absent address. | [Listeners](../backend/tests/Feature/OrderListenerTest.php), [transition matrix](../backend/tests/Feature/TransitionMatrixTest.php) |
| Normalization | Mixed case, whitespace, underscores and canonical spelling, including Waiting for Part. Reapplying normalization preserved all expected labels. | [State cases](../backend/tests/Unit/OrderStateNormalizationTest.php) |
| Billing | Recorded prices survived catalog edits. Three at 0.10, two at 12.25 and labour of 50.75 gave 75.55. Staff and manager edits worked before issue. Later edits and duplicate issue failed. The 110.00 fixture required payment before delivery. | [Invoice snapshots](../backend/tests/Feature/InvoiceSnapshotTest.php), [price history](../backend/tests/Feature/CatalogSnapshotTest.php) |
| Intake and cancellation | Confirmation saved the original receipt time. A repeat failed. Early cancellation could not be invoiced. After diagnosis, cancellation produced one inspection line. Invalid stock and forbidden writes preserved values. | [Intake and billing](../backend/tests/Feature/IntakeBillingTest.php) |
| Booking expiry | Two-day configuration. Exactly at cutoff cancelled with a system actor, one second newer and older Received orders survived. A second run kept one history and one queued message. | [Expiry and settings](../backend/tests/Feature/BookingPolicyTest.php), [scheduled commands](../backend/routes/console.php) |
| Settings | Manager updates persisted. Invalid, missing, out-of-range and staff writes were rejected. A later inspection invoice used 19.95. | [Manager policy](../backend/tests/Feature/BookingPolicyTest.php) |
| Session and login | Both issue time and last activity passed at 30 minutes. At 31 minutes both originally returned 200. Checking idle time before Sanctum refresh now returns 401 and deletes the token. Five denied logins, then 429, then 401 after 61 seconds. This tests the IP window. | [Session boundaries](../backend/tests/Feature/SessionBoundaryTest.php), [ordering change](https://github.com/A7MADZARO/laptop-repair-management-system/commit/0a19ecb2341c84caceeef59ad3461081a491c728) |

## SCRUM-35 · API contract

The [OpenAPI 3.0.3 specification](../frontend/public/openapi.json) passed Swagger CLI validation. [Route comparison](../deploy/qa/check-openapi.mjs) matched **57 method/path pairs** and their bearer requirements, excluding implicit HEAD. Chrome opened `/docs.html`, rendered 57 operations and expanded all four employee/customer activation operations without a Swagger or page error. This comparison does not verify every response field or every role combination.

- [JSON clients](../backend/tests/Feature/ActivationMediaTest.php) still receive HTML on a valid activation GET. Browser forms preserve the signed query. JSON submissions return JSON. See [localized browser cases](../backend/tests/Feature/AccountPageTest.php) for expired, invalid and previously used links.
- [Walk-in matching](../backend/tests/Feature/WalkInCustomerTest.php) returns 200 for a match or 201 for creation. Both employee aliases support filters. Logout, invite, confirm, claim, invoice issue, payment and line deletions need no body. A 204 has no content. PDF downloads and report format selection have explicit media types.

```sh
# From the repository root with dependencies installed
(cd backend && php artisan route:list --path=api/v1 --json) | node deploy/qa/check-openapi.mjs
npx swagger-cli validate frontend/public/openapi.json
```

## SCRUM-37 / SCRUM-38 · Measurements

Use **disposable testing services only**. Verify the resolved environment, MySQL host and schema against the intended empty database before running PHPUnit or seeding. The two runs used separate MySQL 8.4.13 databases and Mailpit 1.35.1 instances. PHP 8.3.38, Laravel 12.78.0, PHPUnit 11.5.58 and PCOV 1.0.12. SMTP transport testing was enabled. Tests using the array mailer remained isolated.

```sh
# From backend, with the disposable test settings already loaded
php artisan about --only=environment
php artisan db:show
TEST_SMTP=1 php -d pcov.enabled=1 -d pcov.directory="$PWD/app" vendor/bin/phpunit \
  --coverage-filter app --coverage-text=/tmp/app.txt --coverage-clover=/tmp/app.xml \
  --log-junit=/tmp/tests.xml --testdox
TEST_SMTP=1 php -d pcov.enabled=1 -d pcov.directory="$PWD" vendor/bin/phpunit \
  --coverage-filter app --coverage-filter routes --coverage-text=/tmp/extended.txt
```

| Run on 22 Dec UTC | Tests / assertions | Executable lines covered | Against 70% |
| --- | ---: | ---: | ---: |
| 22:01 · synced baseline `16b7301`, app | 37 / 933 | 436 / 455 (95.82%) | +25.82 points |
| 22:13 · `fdcfb79`, app | 65 / 1,189 | 443 / 455 (97.36%) | +27.36 points |
| 22:15 · same revision, app and routes | 65 / 1,189 | 547 / 582 (93.99%) | +23.99 points |

Both final runs passed without skips. These are line counts, not branch coverage. The first scope excludes scheduled commands, bootstrap, vendor, tests and the frontend. The second adds routing and console code. The app-only run missed 12 lines across Role, AuthController, ItemController, OrderController and UserController. Clover reports zero measurable statements for some single-line classes including both listeners. Direct assertions verify their effects. No change to shared workflows was needed. A CI coverage job would need a compatible driver, the explicit filter and the isolated SMTP setup.

### Browser and mail

[Setup and safeguards](../deploy/qa/README.md). Built the frontend, served it together with the API on loopback and used a clean seed and empty mailbox. Node 22.24.0, Playwright 1.56.1 and Chrome 159.0.8154.112. Keep throttles enabled.

```sh
# At repository root, with local test credentials already in the environment
APP_ENV=testing node deploy/qa/run.mjs 45 49 52 54 64 65 67 70 78 85 92 94 104 107
# In the same disposable browser backend after the journey
php artisan notifications:send
php artisan notifications:send
```

- 22:13–22:15 UTC. **14/14 passed**. No browser exceptions or unexpected network failures. The runner separately logged one aborted order-detail GET. [Invoice](../deploy/qa/104-settleInvoice.mjs) 75.25, [reports](../deploy/qa/107-reconcileReports.mjs) eight orders, average 0.01 h, paid revenue 95.25 and stock 549.00. Nine local PDF exports were inspected.
- Two dispatches left nine status emails across three orders in Mailpit, including seven distinct Arabic stages for one order and an English booking. [SMTP transport](../backend/tests/Feature/SmtpTransportTest.php) and [bounded outage](../backend/tests/Feature/StatusMailOutageTest.php) passed. External delivery remains unverified.
- Additional local samples found no page-level horizontal overflow across 19 role/navigation views in two languages at 360, 768, 1366 and 1920 px. On a separate synthetic 10,000-order fixture, ten single-client order-number searches peaked at 340.5 ms. Mixed authenticated reads at 20 concurrent clients gave p95 143.4 ms (100 samples), and at 50 clients averaged 118.0 ms (250 samples). Both had zero errors. These short loopback API samples do not measure production capacity or end-to-end page loads.

## Integration gates and deployment

| Revision or combination | Result |
| --- | --- |
| [Main `0885b10`](https://github.com/A7MADZARO/laptop-repair-management-system/commit/0885b10a1609d53147472ba5cfbea22ba5bfd1fa) | [Build and deploy](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50703307610) and [Compose](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50703307614) passed. At 22:16 UTC [readiness](https://repair-production-a67017b0.up.railway.app/api/v1/ready) matched main. Health, Swagger and OpenAPI returned 200. No #73 deployment. |
| #73 plus [#72 `6f0f41a`](https://github.com/A7MADZARO/laptop-repair-management-system/pull/72) | Local disposable backend preview using the #72 lockfile passed 67 tests with 1,227 assertions. See the [release evidence](https://github.com/A7MADZARO/laptop-repair-management-system/blob/6f0f41a18c68ebd12c58d46af16f308c54b0d0fc/docs/release-checks.md) for the isolated restore and production limitations. |
| Same preview plus [#74 `831bfe1`](https://github.com/A7MADZARO/laptop-repair-management-system/pull/74) | **1 failure in 72 tests**. The [staff price update](../backend/tests/Feature/InvoiceSnapshotTest.php#L28) returned 403 instead of 200. The [role gate](https://github.com/A7MADZARO/laptop-repair-management-system/blob/831bfe16ec1a19481c1ea8d150430739e644b864/backend/routes/items.php) blocks the authorized edit. See the [independent reproduction](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50702514535/job/156454426590). |
| Temporary local diagnostic only | Allowing technician, staff and manager on this PUT while retaining controller checks gave 72 passing tests and 1,290 assertions. No route change was published. |

Refresh on the actual merged team revision, repeat the suite and browser checks, and obtain independent approval before merging. The preview is not a merge or deployment. Daily production expiry, external mailbox receipt, production backups and the installed-stock policy still need team evidence or a decision.
