<p align="center">
  <img src="docs/images/cover.svg" width="100%" alt="Laptop Repair Management System">
</p>

<p align="center">
  <a href="https://repair-production-a67017b0.up.railway.app/"><strong>Live application</strong></a> &nbsp; · &nbsp;
  <a href="https://repair-production-a67017b0.up.railway.app/docs.html">Swagger UI</a> &nbsp; · &nbsp;
  <a href="docs/setup.md">Local setup</a> &nbsp; · &nbsp;
  <a href="docs/README.ar.md">العربية</a>
</p>
<p align="center">
  <a href="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/ci.yml"><img src="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/ci.yml/badge.svg?branch=main" alt="CI on main"></a>
  <a href="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/docker.yml"><img src="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/docker.yml/badge.svg?branch=main" alt="Docker smoke test on main"></a>
</p>

A customer books a laptop repair and gets an order number. Reception, technicians and the customer follow that same order from check-in to pickup, with a shared status history and an itemized invoice. The interface and status emails support **English and Arabic**.

## Inside the repair centre

<p align="center">
  <a href="docs/images/services.png"><img width="49%" src="docs/images/services.png" alt="Browse six services, from screen repair to diagnostics"></a>
  <a href="docs/images/tracking.png"><img width="49%" src="docs/images/tracking.png" alt="Track a Latitude 7420 through five stages from Booked to Ready"></a>
</p>

*Service selection and order history from a local demo. [View the Arabic interface](docs/README.ar.md).*

| Role | What they can do |
| :--- | :--- |
| **Customer** | Book a repair, track the device by order number and download a PDF invoice. |
| **Reception** | Confirm bookings, register walk-ins, assign technicians and record payment before handover. |
| **Technician** | Claim a device, record the diagnosis, add parts and labor, and mark the repair ready. |
| **Manager** | Manage employees, configure inspection fees and review revenue reports. |

## Run locally

With Git and Docker Compose installed, run the following in a terminal.

```sh
git clone https://github.com/A7MADZARO/laptop-repair-management-system.git
cd laptop-repair-management-system
docker compose up --build -d --wait --wait-timeout 300
```

Open [the app](http://localhost:5173) and register a customer. Find the verification email in [Mailpit](http://localhost:8025). To try all four roles, follow the [demo account setup](docs/setup.md).

## Explore the project

The [React frontend](frontend/) calls a [Laravel API](backend/) authenticated by Sanctum. MySQL stores repair records. The [order states](backend/app/Domain/OrderState.php) define which changes are allowed, and [listeners](backend/app/Listeners/) record the history and queue status emails.

| Area | Resources |
| :--- | :--- |
| Design | [Architecture](docs/diagrams/architecture.png) · [Data model](docs/diagrams/erd.png) · [Use cases](docs/diagrams/usecase_diagram.png) |
| API and operations | [OpenAPI contract](frontend/public/openapi.json) · [Docker](docs/docker.md) · [Email and scheduling](docs/notifications.md) |
| Testing | [Feature tests](backend/tests/Feature/) · [Browser checks](deploy/qa/README.md) · [GitHub Actions](https://github.com/A7MADZARO/laptop-repair-management-system/actions) |
| Delivery | [Railway deployment](docs/phase4.md) · [Demo walkthrough](docs/defense.md) · [Contributing](CONTRIBUTING.md) |

## Team

[Ahmad Al-Zaro](https://github.com/A7MADZARO) &nbsp; · &nbsp; [Taqi Abu Sarhan](https://github.com/taqio0) &nbsp; · &nbsp; [Muthanna Al-Namoura](https://github.com/Mothannaio)
