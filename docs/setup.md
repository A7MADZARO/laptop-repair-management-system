# Development setup (SCRUM-23)

Initial scaffold only. Generate a local APP_KEY with `docker compose run --rm backend php artisan key:generate --show` and set it in a root `.env` file. Run `docker compose up --build`. Check `http://localhost:8000/api/v1/health`. Database migrations, authentication, UI and tests are pending. Default database passwords are for local development only. Build and runtime verification have not yet been performed.
