# Local browser acceptance

Use a disposable testing instance only. Run from the repository root on Linux with Node 22 and Chrome. The browser binds to the local app on 127.0.0.1:8080 and Mailpit on 127.0.0.1:8025. The runner rejects deployed revisions. Never expose the test stack externally.

1. Build the frontend and serve dist and the Laravel API on one origin. Use a fresh MySQL 8.4 database (repair_ui), PHP 8.3, APP_ENV=testing, a random APP_KEY, APP_URL=http://127.0.0.1:8080, SESSION_DRIVER=file, CACHE_STORE=file, MAIL_MAILER=smtp, MAIL_HOST=127.0.0.1, MAIL_PORT=1025 and MAIL_FROM_ADDRESS=shop@example.test. Use a new Mailpit instance for each journey. Keep DEMO_PASSWORD local and export the same random value in the app and browser shells.
2. Install backend dependencies. Check resolved environment and database host and schema with artisan about and artisan db:show before running php artisan migrate --seed in backend. Never reset a shared database.
3. Run these commands in a disposable checkout. Keep public throttles enabled. Start after a full idle minute if other tests used the same IP. The runner budgets five public requests per minute. Each stage uses the previous stage's in-memory fixtures.

```sh
(cd frontend && npm install && npm run build)
npm install --no-save playwright@1.56.1
npx playwright install --with-deps chrome
APP_ENV=testing node deploy/qa/run.mjs 45
```

Supply the ordered numeric stages from each PR as additional arguments to run the longer journey from a clean seed. Missing requested stages fail the run. Set QA_PDF_DIR to an existing temporary directory to inspect exports outside git. Verify checkout identity using git rev-parse HEAD and git diff before building. Leave the local readiness revision unchanged.

The browser helpers and scenarios build on Ahmad Zaro's review/final-frontend-regression-20261217 workflow. The existing deploy/browser.mjs smoke test remains separate.
