# Notification operations

The Compose scheduler runs `php artisan schedule:work` alongside the API. [Mailpit](http://localhost:8025) captures local mail. Configure production SMTP using the [deployment guide](phase4.md).

| Scheduled command | Frequency | Behavior |
| --- | --- | --- |
| `notifications:send` | Every minute | Sends queued status updates in the customer's preferred language and records each attempt. After three failures the message is marked failed. |
| `bookings:auto-cancel` | Daily | Locks each expired booking and checks its status again before cancellation. The default expiry is three days, configured by `booking_expiry_days`. |

A crash after SMTP acceptance can cause duplicate delivery. Customers can check the latest state in their order history.

See the [scheduled commands](../backend/routes/console.php) and [Docker diagnostics](docker.md).
