# Final demonstration | Laptop Repair Management System

## Ahmad Al-Zaro · customer and architecture

Open the live domain in the customer session. Sign in and book a Dell Latitude using a unique serial number. Read the order number aloud and refresh. Trace the POST from React to OrderController::store, then show the same persisted order in the staff session. The browser test in [deploy/browser.mjs](../deploy/browser.mjs) also checks that a customer attempting staff confirmation receives 403.

## Taqi Abu Sarhan · reception and State

Confirm the booking, assign the technician and show the customer the Received status. Open [OrderState.php](../backend/app/Domain/OrderState.php) and [OrderController.php](../backend/app/Http/Controllers/OrderController.php). State classes own next(), so Diagnosis can move to Waiting for Part while Repair can move to Ready. The API uses the same transition rules for the menu and write validation. A single long controller conditional would mix workflow with authorization. Show that an invalid jump is rejected.

## Muthanna Al-Namoura · technician and Observer

Accept the assigned device, select Under Diagnosis, then Under Repair. Record labor of 50.75 and two parts at 12.25 each, then mark Ready. Staff issue the 75.25 invoice, customer reloads and checks the PDF, staff record payment and deliver. Prepare a catalog part with stock before the demo.

Open [OrderStatusChanged](../backend/app/Events/OrderStatusChanged.php), [RecordOrderHistory](../backend/app/Listeners/RecordOrderHistory.php) and [QueueStatusEmail](../backend/app/Listeners/QueueStatusEmail.php). One event triggers two listeners. This keeps audit history and notification scheduling independent of the controller and automatically covers scheduled cancellation. Direct calls in each status-changing path would duplicate that coordination. The scheduler sends queued messages and limits retries.

## Evidence to show together

Use the latest [main checks](https://github.com/A7MADZARO/laptop-repair-management-system/actions?query=branch%3Amain), [merged pull requests](https://github.com/A7MADZARO/laptop-repair-management-system/pulls?q=is%3Apr+is%3Amerged) and [contributors](https://github.com/A7MADZARO/laptop-repair-management-system/graphs/contributors) for the live presentation. The figures below describe an earlier milestone.

<details>
<summary>Historical Phase 4 test run, Jira breakdown and commit counts</summary>

The [Phase 4 test run](https://github.com/A7MADZARO/laptop-repair-management-system/actions/runs/49368253276) passed 14 PHP tests with 120 assertions. Open [Actions](https://github.com/A7MADZARO/laptop-repair-management-system/actions) and show the PHP test results, React lint/build, production browser check and the main release job. Open [the integration test](../backend/tests/Feature/OrderLifecycleTest.php) for invoice and authorization assertions.

[Board](https://taqio.atlassian.net/jira/software/projects/SCRUM/boards/1) snapshot on 14 December 2026. Scope: SCRUM-1 through SCRUM-40, grouped by Sprint. All 40 tickets were Done.

| Sprint | Done tickets | Done points |
|---|---:|---:|
| 1 | 14 | 66 |
| 2 | 8 | 63 |
| 3 | 8 | 60 |
| 4 | 10 | 62 |
| Total | 40 | 251 |

Mean assigned Done points per group: 62.75. Jira returned future for all four sprints. Historical velocity requires completed sprints and a commitment snapshot. Open Jira Reports → Velocity for any subsequently closed sprints.

### GitHub authors on main through 916ed80

| Account | Commits incl. merges | Share |
|---|---:|---:|
| A7MADZARO | 46 | 97.9% |
| taqio0 | 1 | 2.1% |
| Mothannaio | 0 | 0% |

![Commit counts](contributions.svg)

Counts come from author-filtered commit searches. [Contributors](https://github.com/A7MADZARO/laptop-repair-management-system/graphs/contributors) may exclude merges. [Peer approvals](https://github.com/A7MADZARO/laptop-repair-management-system/pull/21) are separate evidence. Refresh the graph before presenting. The speaking order above is a proposed rehearsal plan.

</details>
