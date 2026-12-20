# Release verification record

Use this record alongside [the deployment guide](phase4.md). Fill in the tested commit, UTC date and a link to the relevant job or redacted observation. Record a blocker if a check cannot run. A local run cannot establish the state of a deployed service.

| Check | Evidence to capture | Result |
| --- | --- | --- |
| Clean build | Lockfile installs in a clean checkout, production image build and smoke job | Pending |
| Source checks | Frontend and PHP lint, format checks and a failing fixture caught on a temporary branch | Pending |
| Mail and scheduler | Authorized inbox receipt and queued to sent transition with UTC timestamps | Pending |
| Backup policy | Database service, schedule, retention and most recent successful backup time | Pending |
| Recovery | Isolated restore, schema and aggregate row counts compared with the source snapshot | Pending |

## After deployment

1. Link the successful main workflow and its commit in the release PR.
2. Compare the commit with the revision returned by `GET /api/v1/ready`. Open `/docs.html` and check that `/openapi.json` loads.
3. Record the outcome in the PR, including any rollback and the last healthy revision.

Keep raw database exports, recipients, signed links, tokens and environment values out of evidence.
