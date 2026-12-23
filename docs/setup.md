# Local development

Install Git and Docker with Compose v2. From the repository root, check that ports 5173, 8000 and 8025 are free.

Start in a fresh clone. Run `cp -n .env.example .env` to keep any existing local configuration intact. The empty settings select disposable development defaults. Use unique random database passwords and a generated Laravel key before the first boot for any persistent development instance. Changing the file alone will not rotate credentials in an existing MySQL volume. Never reuse the development values in production. See the [Railway guide](phase4.md) for the separate production environment.

## Reproducible installs

Compose builds from the committed locks. For native development use Node 22, PHP 8.3 with GD, mbstring and PDO MySQL, Composer 2, Git and Python 3. Run the following from the repository root.

```sh
npm ci --ignore-scripts
(cd frontend && npm ci && npm run build)
(cd backend && composer validate --no-check-publish && composer install --prefer-dist --no-interaction)
```

The root lock covers the browser, OpenAPI validation and source checks. CI verifies the pinned Railway release archive with SHA-256 before use. The frontend lock includes the Swagger UI assets. The PHP lock covers production packages and development checks. When intentionally updating dependencies, regenerate the corresponding lock with its package manager and review the diff before committing it with the manifest. Keep real environment files, authentication files and dependency directories out of Git.

## Choose a sign-in path

- **Customer registration** works with the default settings. Open the app after startup, register and follow the verification link in Mailpit.
- **Four demo roles** are available if you set `DEMO_PASSWORD` in the repository root's local `.env` before startup. Use a unique, randomly generated password. Keep the file private. The local seeder creates or updates these verified accounts with that password.

| Role | Local email |
| --- | --- |
| Customer | `customer@example.test` |
| Reception | `staff@example.test` |
| Technician | `technician@example.test` |
| Manager | `manager@example.test` |

## Start the stack

```sh
docker compose up --build -d --wait --wait-timeout 300
docker compose ps
```

Open the [React app](http://localhost:5173), [API health check](http://localhost:8000/api/v1/health) and [Mailpit inbox](http://localhost:8025). The backend runs migrations and seeds on startup. Run the startup command again after changing the demo password.

## Try one repair

1. As the customer, request a service and copy the order number.
2. In a separate session, sign in as staff, confirm receipt and assign the technician.
3. As the technician, record the diagnosis, move the order into repair, add labor and parts, then mark it ready.
4. As staff, issue the invoice, record payment and deliver the device. As the customer, use **Track a repair** to review the history.

Stop with `docker compose down`. The MySQL volume persists, including any demo accounts. Use [Docker diagnostics](docker.md) for startup issues and a [disposable environment](../deploy/qa/README.md) for acceptance tests. Follow the [production guide](phase4.md) for deployment.
