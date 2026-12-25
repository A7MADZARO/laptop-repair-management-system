# How a repair moves through the system

The [Phase 2 drawing](diagrams/architecture.png) records the original design. This guide follows the implementation, starting with a booking and ending with a paid delivery.

```mermaid
flowchart TD
    Browser["React client"] -->|JSON| Routes["Laravel API /api/v1"]
    Email["Account link in email"] -->|Signed URL| Account["Verification and activation"]
    Routes -->|Public account routes| Account
    Routes -->|Protected routes| Token["TokenActivity and Sanctum"]
    Token --> Access["Role and record checks"]
    Access --> Orders["OrderController"]
    Access --> Items["ItemController"]
    Access --> Billing["InvoiceController and ExportController"]
    Orders -->|Allowed transitions| State["OrderState"]
    Orders -->|Save order| DB[("MySQL")]
    Items -->|Stock and work items| DB
    Billing -->|Invoices and reports| DB
    Account --> DB
    Orders --> Event["OrderStatusChanged"]
    Expire["Daily booking expiry"] --> Event
    Event --> History["RecordOrderHistory"]
    Event --> Queue["QueueStatusEmail"]
    History --> DB
    Queue --> DB
    DB -->|Queued status changes| Send["notifications:send every minute"]
    Send --> SMTP["SMTP"]
    Account -->|Verification and invitations| SMTP
```

## Where decisions happen

- [API routes](../backend/routes/api.php) group protected requests behind [TokenActivity](../backend/app/Http/Middleware/TokenActivity.php) and Sanctum. An inactive account or an idle token older than 30 minutes cannot continue. Check the route groups for fixed role restrictions and the controllers for record-specific permissions. [Account activation](../backend/routes/activation.php) uses expiring signed links.
- [OrderController](../backend/app/Http/Controllers/OrderController.php) scopes customer orders by device owner. The server checks the assigned technician while holding the order lock. A visible action in the UI never grants permission by itself.
- [ItemController](../backend/app/Http/Controllers/ItemController.php) locks the order and stock rows before deducting inventory. It stores the unit price on the order line. The [invoice](../backend/app/Http/Controllers/InvoiceController.php) uses those prices and sums amounts in cents. [PDF exports](../backend/app/Http/Controllers/ExportController.php) reuse the invoice and report access checks.

## State pattern

[OrderState::for](../backend/app/Domain/OrderState.php) maps nine status labels to seven classes. Each class defines its own `next()` list. The order detail view filters the list by actor and payment. The write path in `OrderController::change` checks the transition again under a lock. This keeps the menu and the API on the same workflow when another user changes an order.

| Current state | Possible next states before access checks |
| --- | --- |
| Booked | Received, Cancelled |
| Received | Under Diagnosis, Cancelled |
| Under Diagnosis | Waiting for Part, Under Repair, Unrepairable, Cancelled |
| Waiting for Part | Under Repair, Cancelled |
| Under Repair | Waiting for Part, Ready, Unrepairable, Cancelled |
| Ready or Unrepairable | Delivered, after payment |
| Delivered or Cancelled | None |

For example, a customer can cancel a booking they own while it is Booked. Staff or a manager must confirm receipt. An assigned technician can move a device from Under Repair to Ready. The order needs at least one recorded part or service first, because items are locked after Ready and the invoice needs a line. A staff member attempting delivery before payment gets HTTP 409. See the [transition matrix](../backend/tests/Feature/TransitionMatrixTest.php) and [lifecycle test](../backend/tests/Feature/OrderLifecycleTest.php).

## Observer pattern

1. Order creation, status changes and scheduled expiry dispatch [OrderStatusChanged](../backend/app/Events/OrderStatusChanged.php) with the order, previous state and actor. Automatic cancellation uses a null actor.
2. [RecordOrderHistory](../backend/app/Listeners/RecordOrderHistory.php) stores the transition. [QueueStatusEmail](../backend/app/Listeners/QueueStatusEmail.php) records the new status and recipient ID when the customer has an email address. Both listeners run synchronously. Storing the status preserves the message even if another change happens before delivery.
3. The [scheduler](../backend/routes/console.php) processes queued notifications every minute and marks a row failed after three unsuccessful attempts. It also checks expired bookings daily. Status changes can complete while SMTP is unavailable. Verification and invitation mail use a separate immediate send path.

The event lets a new listener observe both manual and scheduled changes without adding a new call to every controller and command. The [mail outage test](../backend/tests/Feature/StatusMailOutageTest.php) exercises the delivery failure path.

## Deployment

The production [Dockerfile](../Dockerfile) serves the built React application and Laravel from one Apache container. [The deployment guide](phase4.md) describes the separate database, scheduler, environment variables and revision check. Local Compose uses Vite and Mailpit. A local SMTP test establishes delivery to Mailpit only.
