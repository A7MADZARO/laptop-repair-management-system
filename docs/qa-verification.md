# Final regression record

Use a disposable MySQL database and Mailpit. Record the tested commit, UTC date, command, result and redacted evidence. A passing workflow on a documentation change does not establish coverage for rows marked pending.

| Area | Expected observation | Test or evidence |
| --- | --- | --- |
| Order history | Old state, new state and actor recorded once for a transition | Pending |
| Notification | Status snapshot queued for an address, no row without a recipient | Pending |
| Billing | Quantities, decimal totals and per-order price snapshots match the invoice | Pending |
| Booking expiry | Exactly at cutoff cancels, fresh and confirmed orders survive, second run is safe | Pending |
| Settings | Manager update persists, invalid or unauthorized requests leave the value unchanged | Pending |
| API contract | Signed activation paths, response media types and request bodies match the routes | Pending |
| Browser | [Full journey](../deploy/qa/README.md) runs on a fresh seed with all 14 stages | Pending |

## Measuring coverage

Run from `backend` after verifying the test environment and database. With Xdebug installed, use `XDEBUG_MODE=coverage vendor/bin/phpunit --coverage-filter app --coverage-text`. Record the driver version, executable and covered line counts, percentage and remaining gaps. Distinguish measured line coverage from the number of tests, assertions or mapped routes.
