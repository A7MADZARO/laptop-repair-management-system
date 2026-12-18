# Local Docker diagnostics

Start with the [local setup guide](setup.md). The Compose defaults for `APP_KEY` and database passwords are for local development only.

| Service | How to check it |
| --- | --- |
| Frontend | Open [Vite](http://localhost:5173) and its [proxied health check](http://localhost:5173/api/v1/health). |
| Backend | Open [readiness](http://localhost:8000/api/v1/ready) to check the API and its database connection. |
| MySQL | Run `docker compose exec backend php artisan migrate:status` to check migrations. |
| Scheduler | Run `docker compose exec scheduler php artisan schedule:list` to inspect scheduled work. |
| Mailpit | Look for verification and order emails in the [local inbox](http://localhost:8025). |

If startup stalls, run these commands from the repository root.

```sh
docker compose config --quiet
docker compose ps -a
docker compose logs --tail=80 db backend frontend scheduler mailpit
```

Review logs locally and remove sensitive values before sharing. Stop with `docker compose down` to keep the database volume. Run destructive tests only against a separate, disposable database.

The [Docker smoke test](../.github/workflows/docker.yml) checks the stack in an isolated GitHub Actions runner.
