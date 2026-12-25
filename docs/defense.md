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

At [4f18a7f](https://github.com/A7MADZARO/laptop-repair-management-system/commit/4f18a7f479b6c33ee6bb6284a0db5ab894cf4265), [CI](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/51723356556) and [Docker smoke](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/51723356492) passed. PHPUnit ran **77 tests with 1,350 assertions** on PHP 8.3, MySQL 8.4 and Mailpit. For the defense, refresh the test count from the [latest main run](https://github.com/A7MADZARO/laptop-repair-management-system/actions?query=branch%3Amain) and show the exact revision being demonstrated. Run the [browser journey](../deploy/qa/README.md) on isolated data.

### Jira sprints

The [board](https://taqio.atlassian.net/jira/software/projects/SCRUM/boards/1) has 23 stories, 17 tasks and 69 subtasks, all Done, in four closed sprints. The table counts only stories and tasks. The planned ranges were revised on 18 December to organize work by course phase, and all 109 items were created on 14 November.

| Sprint | Planned range | Closed | Stories and tasks | Estimated points | Completed points |
| --- | --- | --- | ---: | ---: | ---: |
| 1 | 6 Oct – 23 Oct | 18 Dec | 14 | 66 | 66 |
| 2 | 24 Oct – 11 Nov | 18 Dec | 8 | 63 | 63 |
| 3 | 12 Nov – 12 Dec | 18 Dec | 8 | 60 | 60 |
| 4 | 13 Dec – 22 Dec | 23 Dec | 10 | 62 | 34 |

The [Velocity report](https://taqio.atlassian.net/jira/software/projects/SCRUM/boards/1/reports/velocity) shows a commitment of zero for every sprint, because the first three planned starts came before the issues existed and the ten items of sprint 4 were already Done when it started. Four of those stories were reopened and closed again, which gives its 34 completed points. The average is 223 ÷ 4 = **55.75 points**. Use issue histories and dated PRs to explain when work happened. These retrospective groups cannot establish a historical delivery rate.

### Contributions through b650dea

| Contributor | Commits excluding merges | Commits including merges |
| --- | ---: | ---: |
| Ahmad Zaro | 84 | 113 |
| Taqi AbuSarhan | 24 | 43 |
| Mothanna | 24 | 26 |

Show the [contributor graph](https://github.com/A7MADZARO/laptop-repair-management-system/graphs/contributors) together with [merged pull requests and reviews](https://github.com/A7MADZARO/laptop-repair-management-system/pulls?q=is%3Apr+is%3Amerged). Commit totals depend on merge strategy and do not measure effort. Refresh the local counts before presenting.

```sh
git fetch origin main
git rev-parse origin/main
git shortlog -sn --no-merges origin/main
git shortlog -sn origin/main
```
