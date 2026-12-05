# Local Docker setup (SCRUM-39)
Development only. Default credentials and APP_KEY are insecure for production. Set unique secrets before non-local use.

Run docker compose up --build from the repository root. Migrations and seed run at startup. Set DEMO_PASSWORD for demo accounts. Frontend: http://localhost:5173. Backend: http://localhost:8000. Mailpit: http://localhost:8025.

Check docker compose ps and docker compose logs backend. Run docker compose exec backend php artisan migrate:status. Never run destructive tests against the development database. Stop with docker compose down. Runtime and cross-machine verification remain pending.
