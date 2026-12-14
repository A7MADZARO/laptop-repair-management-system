# Phase 4 deployment

The root Dockerfile builds React and Swagger UI, installs PHP production dependencies separately, and serves the static assets and Laravel API from one non-root Apache container. The local Compose stack still uses Vite and Mailpit.

## Railway setup

1. Create a project with a MySQL service and an empty application service named repair. Keep MySQL's volume attached. Use one web replica because the image also starts the Laravel scheduler. Keep this service private until the application variables are configured. Set the application target port to 8080 and generate a public domain. Use CLI deployment from Actions only to avoid duplicate releases.
2. Add the application variables below in Railway. Replace the domain and values marked with angle brackets. The reference names assume the database service is called MySQL. Generate the application key once with `php -r "echo 'base64:'.base64_encode(random_bytes(32));"`. Keep it stable across releases. Use an authorized sender and working SMTP service with outbound access. Railway needs to supply RAILWAY_PUBLIC_DOMAIN for HTTPS signed links.
3. On first boot the service applies migrations and creates the first manager. Remove the two INITIAL_MANAGER variables after successful initialization. Sign in as manager, create staff and technician users and send their activation links. Register a customer using a separate mailbox. Never upload development data or seed demo users into production.
4. In GitHub Settings → Environments → production, store a Railway project token scoped to this environment as the secret RAILWAY_TOKEN. Add variables RAILWAY_SERVICE=repair and PRODUCTION_URL=https://your-domain without a trailing slash. Restrict production to main and require one peer approval and passing CI on main via repository rules. Keep secrets out of PRs.
5. Merge the reviewed PR. The main run rebuilds, tests and uploads the checkout. The release job polls /api/v1/ready for the exact commit and checks /openapi.json. For a retry run CI manually on main. If a rollout fails, inspect the Railway deployment log and restore the last healthy image. Use backward-compatible migrations and take a database snapshot before schema changes.

```dotenv
PORT=8080
APP_URL=https://<public-domain>
APP_KEY=<generated-key>
DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
INITIAL_MANAGER_EMAIL=<manager-email>
INITIAL_MANAGER_PASSWORD=<unique-random-password-at-least-16-characters>
MAIL_MAILER=smtp
MAIL_HOST=<smtp-host>
MAIL_PORT=587
MAIL_USERNAME=<smtp-user>
MAIL_PASSWORD=<smtp-secret>
MAIL_FROM_ADDRESS=<verified-sender>
```

## Live acceptance record

Open the HTTPS domain and /docs.html. In Swagger execute GET /health, then POST /auth/login. Copy the returned token into Authorize. Check /auth/me and log out after testing. Do not capture credentials or tokens in the demonstration.

Use two private browser profiles and follow [the demo](defense.md). Record the deployment URL, Actions run, order number, status after reload, authorization rejection and invoice amount in the presentation. The GitHub production job uses an isolated MySQL service. Repeat the check on the public host before claiming a live deployment.
