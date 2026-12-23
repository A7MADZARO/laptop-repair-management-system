# QA verification for #73

**23 December 2026 UTC** · Tested [`6915c7f72f0e644e16d521ae9723b24e571a36fe`](https://github.com/A7MADZARO/laptop-repair-management-system/commit/6915c7f72f0e644e16d521ae9723b24e571a36fe) on `fix/SCRUM-38-qa-contract`. The [two-parent merge](https://github.com/A7MADZARO/laptop-repair-management-system/commit/8e136c870e066c95c83707be572eed2597c10c5c) joined `17aac36` to [main `74bf83309300b28c5b2096bcdd8b929dc988a048`](https://github.com/A7MADZARO/laptop-repair-management-system/commit/74bf83309300b28c5b2096bcdd8b929dc988a048) after #74 and #72. It retained the [Role alias and TokenActivity priority](../backend/bootstrap/app.php) so inactivity is checked before Sanctum updates the token.

[CI](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/51331997689) and [Docker smoke](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/51331997752) passed for this code revision. The extended coverage, ordered journey, message reconciliation and interactive Swagger checks below ran locally with disposable data.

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
| Service authorization | Staff and manager each changed a Ready order's price before billing. Both received 409 after issue. Customers and unassigned technicians could not change the price. Only the assigned technician could add or remove services while editable. Issued totals stayed fixed. | [Role matrix](../backend/tests/Feature/RouteAccessTest.php), [invoice snapshots](../backend/tests/Feature/InvoiceSnapshotTest.php) |
| Installed parts | Recording two units reduced stock from five to three. Removal by the assigned technician before closure restored five. Parts kept on Cancelled or Unrepairable orders stayed deducted and locked. | [Installed parts](../backend/tests/Feature/InstalledPartTest.php), [policy confirmation](https://github.com/A7MADZARO/laptop-repair-management-system/pull/72#issuecomment-7992325844) |

**#74 resolved.** The earlier preview denied a staff price edit with 403. The [route correction](https://github.com/A7MADZARO/laptop-repair-management-system/commit/fe2d56198e0a2460ce9a4ea4e2208ad0a2ce3a6a) landed in [main](https://github.com/A7MADZARO/laptop-repair-management-system/commit/62ec0935ad93cb6a8008a785b05bc8a75b0fb355). The existing role matrix and snapshot tests both passed against the integrated routes.

## SCRUM-35 · API contract

- [OpenAPI 3.0.3](../frontend/public/openapi.json) passed the locked Swagger CLI. The [comparison](../deploy/qa/check-openapi.mjs) matched **57/57** Laravel method/path pairs excluding implicit HEAD, including 46 bearer-protected operations and 38 with explicit route roles. It checks declared response media and forbids content on 204. Assignment, ownership, state and invoice restrictions also depend on controller logic. The feature tests exercise those rules.
- Chrome opened [Swagger UI](../frontend/public/docs.html), expanded all 57 operations and matched their rendered response codes to the specification. No console errors, page exceptions, failed requests or rendering errors occurred. This checks the documentation display. It does not exercise every response variant over HTTP.
- Both customer and employee activation GET and POST expose the signed query parameters. Valid GETs return HTML even to [JSON clients](../backend/tests/Feature/ActivationMediaTest.php). Forms retain the signed query and JSON submissions return JSON. [Account pages](../backend/tests/Feature/AccountPageTest.php) cover localized and invalid links.
- Reviewed body requirements, authentication and validation failures, employee aliases, [walk-in match or creation](../backend/tests/Feature/WalkInCustomerTest.php) (200 or 201), service price edits and invoice/report PDFs. Logout, invite, confirm, claim, invoice issue, payment and line deletion require no payload.

```sh
(cd backend && php artisan route:list --path=api/v1 --json) | node deploy/qa/check-openapi.mjs
node_modules/.bin/swagger-cli validate frontend/public/openapi.json
```

## SCRUM-37 / SCRUM-38 · Reproduction and coverage

Linux containers with PHP 8.3.38, Laravel 12.77.0, PHPUnit 11.5.58, PCOV 1.0.12, MySQL 8.4.13, Mailpit 1.35.1, Node 22.24.0, Playwright 1.56.1 and Chrome 159.0.8154.112. Clean installs left all three lockfiles unchanged. All 77 tracked backend PHP files passed syntax checks. The changed-source Pint PSR-12 and Prettier checks, negative fixtures, Biome and frontend build passed.

```sh
# Repository root, with origin/main fetched
npm ci --ignore-scripts
(cd frontend && npm ci && npm run build)
(cd backend && composer validate --no-check-publish && composer install --no-interaction --prefer-dist && composer check-platform-reqs)
python3 deploy/check-format.py "$(git merge-base origin/main HEAD)"
bash deploy/test-format.sh
```

Use isolated testing services only. Check the resolved environment, host and database before tests or seeding. PHPUnit began on an empty schema. The browser, production image smoke and Compose checks used separate databases. Both coverage runs enabled SMTP testing with a local Mailpit sink.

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

| Scope at UTC | Tests / assertions | Executable lines covered | Above 70% |
| --- | ---: | ---: | ---: |
| 12:28:01 · `backend/app` | 75 / 1,332 | 451 / 455 (99.12%) | 29.12 points |
| 12:28:19 · `backend/app` and `backend/routes` | 75 / 1,332 | 578 / 605 (95.54%) | 25.54 points |

Both passed without skips. These figures measure line coverage. The second scope includes API and console routes. Clover reported three missed statements in AuthController and one in UserController. Some single-line classes, including the listeners, have no measurable statements in this report. Direct assertions check their effects.

### Ordered browser journey and Mailpit

Served the built frontend and API on loopback with a clean [QA seed and mailbox](../deploy/qa/README.md). Throttling stayed enabled.

```sh
# At repository root, with local test credentials already in the environment
APP_ENV=testing node deploy/qa/run.mjs 45 49 52 54 64 65 67 70 78 85 92 94 104 107
# In the same disposable browser backend after the journey
php artisan notifications:send
php artisan notifications:send
```

**14/14 passed.** The ordered stages covered customer verification (45), employee management (49), walk-in registration (52), online booking (54), intake (64), assignment and claim (65), diagnosis (67), history (70), tracking (78), parts (85), catalog (92), services (94), [settlement](../deploy/qa/104-settleInvoice.mjs) and [reports](../deploy/qa/107-reconcileReports.mjs).

| Check | Observed result |
| --- | --- |
| Invoice and reports | Two parts at 12.25 plus labour at 50.75 gave 75.25. Unpaid delivery was refused. Paid repair 75.25 plus paid inspection 20.00 gave **95.25** across two invoices. The unpaid 25.00 inspection was excluded. Stock value was **549.00**, with one active item out of stock. |
| Order timing | Eight orders. The two orders reaching Ready took 62 and 0 seconds from receipt according to their histories. The mean was 31 seconds, displayed as **0.01 h** after rounding. |
| Localization and exports | English LTR and Arabic RTL passed, including mobile at 390 × 844. Rendered and checked nine PDF exports against the totals above, covering three invoice views and both languages for orders, revenue and stock. |
| Browser network | One order-detail GET was cancelled with `ERR_ABORTED` at the same millisecond as a new page navigation. The same read completed 190 ms later. No failed write, lost state, browser exception or other network error was observed. |
| Queued delivery | Nine queued status changes across three orders became nine sent rows with one attempt each. Two dispatches took Mailpit from 4 messages to 13 and then 13. Matched recipients, order numbers, seven distinct Arabic stages and an English booking. [Transport](../backend/tests/Feature/SmtpTransportTest.php) and [outage handling](../backend/tests/Feature/StatusMailOutageTest.php) passed. |

### Release checks and limits

- The local production image became ready and passed the browser smoke test as an unprivileged runtime. The independent Compose stack exposed healthy backend and frontend endpoints. Its minute scheduler delivered a separate synthetic message to Mailpit at 12:30 UTC on the first attempt. Restoring a dump into a network-disabled MySQL container matched schema, indexes, foreign keys, checksums and counts for **15 tables and 11 rows**. See the [hosted Compose run](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/51331997752/job/158581316397).
- For [#72](https://github.com/A7MADZARO/laptop-repair-management-system/pull/72#pullrequestreview-6479106105), the separate release review at `afede0a` passed 47 tests with 1,076 assertions, 14 browser stages, nine status deliveries and isolated recovery. After merge, [main CI and deployment](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/51331560852) and [Docker](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/51331560877) passed. At 12:28 UTC [readiness](https://repair-production-a67017b0.up.railway.app/api/v1/ready) reported `74bf833`. This confirms the main deployment only.
- [Operational limitations](release-checks.md) remain. External mailbox receipt and the daily production expiry run are unverified. Railway's current plan does not allow creating or scheduling volume backups. Production recovery remains unverified. All test messages and restore data were synthetic.

[Earlier QA measurements](https://github.com/A7MADZARO/laptop-repair-management-system/blob/17aac36cb39acadad017dbc9befa20489d8ab3c0/docs/qa-verification.md) include separate layout and load samples from 22 December. Those figures apply to the earlier revision.
