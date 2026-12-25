<p align="center">
  <a href="https://repair-production-a67017b0.up.railway.app/"><img src="docs/images/cover.svg" width="100%" alt="Laptop Repair Management System. A laptop opens into its parts while the order moves from Booked to Delivered."></a>
</p>

<p align="center">
  <a href="https://repair-production-a67017b0.up.railway.app/"><strong>Open the live site</strong></a> &nbsp; · &nbsp;
  <a href="https://repair-production-a67017b0.up.railway.app/docs.html">API documentation</a> &nbsp; · &nbsp;
  <a href="#run-it-locally">Run it locally</a> &nbsp; · &nbsp;
  <a href="docs/README.ar.md">العربية</a>
</p>
<p align="center">
  <a href="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/ci.yml"><img src="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/ci.yml/badge.svg?branch=main" alt="CI on main"></a>
  <a href="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/docker.yml"><img src="https://github.com/A7MADZARO/laptop-repair-management-system/actions/workflows/docker.yml/badge.svg?branch=main" alt="Docker smoke test on main"></a>
</p>

A customer books a laptop repair and gets an order number. Reception, technicians and the customer follow that same order from check-in to pickup, with one shared status history and an itemized invoice. The site and its status emails work in **English and Arabic**.

## One repair, four roles

<table>
  <tr>
    <td width="50%" valign="top">
      <p><img src="docs/images/customer.png" alt="Tracking page: a Latitude 7420 has passed Booked, Received, Under Diagnosis and Under Repair, and is now Ready"></p>
      <p><strong>Customer</strong><br>Books a repair, follows it by order number and downloads the invoice as a PDF.</p>
    </td>
    <td width="50%" valign="top">
      <p><img src="docs/images/reception.png" alt="Unpaid repair invoice for 75.25 with the Record payment button"></p>
      <p><strong>Reception</strong><br>Confirms bookings, registers walk-ins, assigns technicians and records payment before handover.</p>
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <p><img src="docs/images/technician.png" alt="Order page of an HP ProBook 450 that is waiting for a part, with the next status to choose"></p>
      <p><strong>Technician</strong><br>Claims a laptop, records the diagnosis, adds parts and services, then marks it ready.</p>
    </td>
    <td width="50%" valign="top">
      <p><img src="docs/images/manager.png" alt="Revenue report with two paid invoices and a total of 95.25"></p>
      <p><strong>Manager</strong><br>Manages employees, prices and the inspection fee, and reads the stock and revenue reports.</p>
    </td>
  </tr>
</table>

*Parts of the running site, with sample data. [See them in Arabic](docs/README.ar.md).*

## How an order moves

<p align="center">
  <img src="docs/images/order-path.svg" width="100%" alt="Booked, Received, Under Diagnosis, Under Repair, Ready, Delivered. Diagnosis and repair can wait for a part or end as Unrepairable. Any step before Ready can be cancelled. Delivery comes after payment.">
</p>

- **State pattern.** Small [state classes](backend/app/Domain/OrderState.php) list the steps that may come next, so the site and the API follow the same rules.
- **Observer pattern.** Every change raises one [event](backend/app/Events/OrderStatusChanged.php). Its [listeners](backend/app/Listeners/) save the history and queue the customer's email.

## Run it locally

With Git and Docker Compose installed, run the following in a terminal.

```sh
git clone https://github.com/A7MADZARO/laptop-repair-management-system.git
cd laptop-repair-management-system
docker compose up --build -d --wait --wait-timeout 300
```

Open [the app](http://localhost:5173) and register a customer. Find the verification email in [Mailpit](http://localhost:8025). To try all four roles, follow the [demo account setup](docs/setup.md).

## Explore the project

The [React site](frontend/) calls a [Laravel API](backend/) that signs users in with Sanctum tokens and keeps the records in MySQL. GitHub Actions checks every pull request and publishes `main` to Railway.

| Topic | Where to look |
| :--- | :--- |
| Design | [Architecture](docs/architecture.md) · [Data model](docs/diagrams/erd.md) · [Use cases](docs/diagrams/usecase_diagram.png) |
| API and operations | [OpenAPI contract](frontend/public/openapi.json) · [Docker](docs/docker.md) · [Email and scheduling](docs/notifications.md) |
| Testing | [PHPUnit tests](backend/tests/) · [Browser journey](deploy/qa/README.md) · [QA record](docs/qa-verification.md) · [GitHub Actions](https://github.com/A7MADZARO/laptop-repair-management-system/actions) |
| Delivery | [Railway deployment](docs/phase4.md) · [Demo walkthrough](docs/defense.md) · [Contributing](CONTRIBUTING.md) |

The [docs folder](docs/README.md) lists every document and what it covers.

## Team

<table>
  <tr>
    <td align="center" valign="top" width="280"><a href="https://github.com/A7MADZARO"><img src="https://github.com/A7MADZARO.png?size=160" width="72" alt=""><br><strong>Ahmad Al-Zaro</strong></a><br>Team lead and backend</td>
    <td align="center" valign="top" width="280"><a href="https://github.com/taqio0"><img src="https://github.com/taqio0.png?size=160" width="72" alt=""><br><strong>Taqi Abu Sarhan</strong></a><br>Frontend and interface</td>
    <td align="center" valign="top" width="280"><a href="https://github.com/Mothannaio"><img src="https://github.com/Mothannaio.png?size=160" width="72" alt=""><br><strong>Muthanna Al-Namoura</strong></a><br>QA and documentation</td>
  </tr>
</table>
