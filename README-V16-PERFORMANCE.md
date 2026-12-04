# PawCare V16 — Performance & Resource Optimization

Baseline: V15 full source plus V15.0.1 auth/navbar patch. No UI changes, migration, secrets, session or payment changes. Apply the patch to the existing Git project, not the production database.

## Changes
- Home: no unused service collection; rating aggregate uses a subquery of active service IDs. Existing public catalog remains live.
- Admin dashboard: five booking count/sum queries consolidated into two. Date range is index-friendly where an index exists. Archived paid values are included exactly as previously; active counters exclude soft-deleted rows.
- Reports: four summary queries consolidated into one, no summary queries for CSV; preserve streaming, export sanitization, authorization and data scope.
- Hotel capacity: three count/exists queries per night for a selected package consolidated into one. Grooming uses a range predicate and no unused pet eager-load. Transaction locks and final server-side availability checks are unchanged.
- Calendar: explicit 3-second connect timeout; retain existing total timeouts and error handling. Midtrans/Resend/auth unchanged.
- Dockerfile.vercel: precompile views and route cache at build time; no build-time config:cache or secrets. Apache browser cache for actual public static assets under css/js/images only (1 hour). Dynamic HTML and private responses retain no-store. Verify effective headers on production.
- Git: disable automatic deployments on named release branches v8–v16 in the new config; CI continues, main remains enabled. Existing old branch commits can still have old config. This reduces preview churn, not historical memory usage.

## Release
1. Start from clean, synced V15.0.1 main (or confirmed latest V15.0.1 release branch). Create v16-release. Apply patch with git apply --check before git apply. Commit and push.
2. Wait for exact commit GitHub Actions success (PawCare V16 CI). Preview is intentionally disabled on v16-release; no automatic preview expected. Full CI uses synthetic records. Build-time Docker steps require Vercel build verification.
3. Ensure registry has spare slots and Vercel account is unpaused, retain active production and rollback images. Verify existing restorable backup. Run scripts/v16-deploy-preflight.sh; merge --ff-only into main, push once. No schema migration added.
4. Verify Vercel Ready and the actual production alias. Check public home/catalog, login/register, customer dashboard, admin dashboard, booking availability, payment and email functionality with authorized test accounts. Avoid real payment or repeated email sends solely for testing.

## Measurement
Record team-wide and project-specific usage where available before release, then compare similar traffic periods after release (7 days minimum). Compare daily provisioned GB-hours, request volume, latency p50/p95 and errors. A smaller number of SQL round trips is not a guaranteed GB-hour reduction. Keep an eye on other team projects and preview traffic. 360 GB-hours / 30 days is a planning average of 12 GB-hours/day, not a daily quota. The one-time grace period is temporary. No traffic or billing data was accessible here.

For read-only spot checks: curl -sS -o /dev/null -w 'HTTP %{http_code} TTFB %{time_starttransfer}s total %{time_total}s\n' https://www.pawcare.web.id/ ; repeat for /layanan. Inspect static cache using curl -I https://www.pawcare.web.id/css/v15.css. Do not load-test a quota-constrained production site. Verify no-store on dynamic responses. Compare same region/time/traffic; these curl timings are not a billing measurement.

## QA status
PHP syntax, Apache configuration syntax, bash syntax, JSON validation, independent SQLite aggregate fixtures and patch apply checks can be run without dependencies. Full PHPUnit, MySQL, browser and Vercel build must run in CI/hosting; no production benchmark or savings claim. New feature tests verify homepage data scope, private cache policy, live counters and hotel query budget. No schema changes.
