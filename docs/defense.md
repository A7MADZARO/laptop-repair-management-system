# Final demonstration | Laptop Repair Shop Management System

Use the [live app](https://repair-production-a67017b0.up.railway.app/) in separate customer, staff and technician sessions. Sign in before the demo. Ask the manager to prepare a service and a part priced at 12.25 with at least two in stock. Keep a separate part with just one unit for the stock check. Use authorized demo accounts, a unique serial number and fictional customer details. Keep passwords, request headers and signed links off screen.

## Ahmad Al-Zaro · booking and deployment

1. Book a Dell Latitude as the customer. Read the order number aloud, refresh and locate the same order in the staff session.
2. Trace [the React request](../frontend/src/main.jsx) to [OrderController::store](../backend/app/Http/Controllers/OrderController.php). A customer booking starts at Booked. A staff walk-in starts at Received.
3. Open [the workflow](../.github/workflows/ci.yml), show the latest successful main jobs and compare the deployed [readiness revision](https://repair-production-a67017b0.up.railway.app/api/v1/ready) with the commit. Use the public health operation in [Swagger UI](https://repair-production-a67017b0.up.railway.app/docs.html) without displaying credentials.

## Taqi Abu Sarhan · reception, access and State

1. Confirm receipt as staff and assign a technician. Refresh the customer session. Show that the booking has changed to Received.
2. Open [OrderState::for](../backend/app/Domain/OrderState.php) and [OrderController::change](../backend/app/Http/Controllers/OrderController.php). The state class defines the possible moves. The controller also checks the actor, assignment and payment. The UI offers the filtered actions. See the [implementation diagram](architecture.md).
3. Trace the rejected jump from Received to Ready in the [transition test](../backend/tests/Feature/TransitionMatrixTest.php). For authorization, show the [browser smoke test](../deploy/browser.mjs) where a customer cannot confirm receipt.

## Muthanna Al-Namoura · technician, Observer and QA

1. Open the assigned order. Move to Under Diagnosis, add the diagnosis, then move to Under Repair.
2. While the order is editable, request two of the scarce part. Show the insufficient stock warning. Use the stocked part for two units at 12.25 and add a service for 50.75. Enter a price note if overriding the catalog price. Mark the order Ready.
3. Staff issue the invoice. Verify **2 × 12.25 + 50.75 = 75.25** in the customer PDF. Delivery is unavailable before payment. The [lifecycle test](../backend/tests/Feature/OrderLifecycleTest.php) also checks HTTP 409 for an unpaid delivery request. Record payment, deliver and refresh the customer history.
4. Trace [OrderStatusChanged](../backend/app/Events/OrderStatusChanged.php) to [RecordOrderHistory](../backend/app/Listeners/RecordOrderHistory.php) and [QueueStatusEmail](../backend/app/Listeners/QueueStatusEmail.php). The [scheduler](../backend/routes/console.php) sends the queued message. Show how a mail outage affects delivery attempts in the [outage test](../backend/tests/Feature/StatusMailOutageTest.php).

## Evidence and dates

### Test and deployment baseline

At [11b5d56](https://github.com/A7MADZARO/laptop-repair-management-system/commit/11b5d56a1249d1e69a6f03c7a541d0ce83c3f454), [CI](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50401075750) and [Docker smoke](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/50401075795) passed. A local run of this revision with PHP 8.3, MySQL 8.4 and Mailpit passed **33 tests with 871 assertions**. For the defense, refresh the test count from the [latest main run](https://github.com/A7MADZARO/laptop-repair-management-system/actions?query=branch%3Amain) and show the exact revision being demonstrated. Run the [browser journey](../deploy/qa/README.md) on isolated data.

### Jira snapshot · 18 December 2026

The [board](https://taqio.atlassian.net/jira/software/projects/SCRUM/boards/1) had 23 stories, 17 tasks and 69 subtasks marked Done. The estimates below count only stories and tasks. The planned ranges were revised retrospectively on 18 December to organize work by course phase. All 109 items were created on 14 November. The first three sprints closed on 18 December.

| Sprint | Planned range | Stories and tasks | Done points | Commitment in report |
| --- | --- | ---: | ---: | ---: |
| 1 | 6 Oct – 23 Oct | 14 | 66 | 0 |
| 2 | 24 Oct – 11 Nov | 8 | 63 | 0 |
| 3 | 12 Nov – 12 Dec | 8 | 60 | 0 |
| 4 | 13 Dec – 22 Dec | 10 | 62 | Active at snapshot |

The [Velocity report](https://taqio.atlassian.net/jira/software/projects/SCRUM/boards/1/reports/velocity) averaged **63 points** over the three closed sprints. Their planned starts predate issue creation, so the recorded commitment is zero. The fourth sprint's 62 Done points bring the scope total to 251. They were outside the closed-sprint average. Use issue histories and dated PRs to explain when work happened. These retrospective groups cannot establish a historical delivery rate.

### Contributions through 11b5d56

| Contributor | Commits excluding merges | Commits including merges |
| --- | ---: | ---: |
| Ahmad Zaro | 71 | 93 |
| Taqi AbuSarhan | 18 | 37 |
| Mothanna | 16 | 16 |

Show the [contributor graph](https://github.com/A7MADZARO/laptop-repair-management-system/graphs/contributors) together with [merged pull requests and reviews](https://github.com/A7MADZARO/laptop-repair-management-system/pulls?q=is%3Apr+is%3Amerged). Commit totals depend on merge strategy and do not measure effort. Refresh the local counts before presenting.

```sh
git fetch origin main
git rev-parse origin/main
git shortlog -sn --no-merges origin/main
git shortlog -sn origin/main
```
