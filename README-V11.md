# PawCare V11 — Hybrid Premium Workspace

Baseline: V10 UI release plus V10 Blade hotfix. Apply only to the existing project after the hotfix. No migration, credentials, scheduler, payment or notification delivery changes. Customer home uses the existing customer dashboard controller and adds two account-scoped read queries. No fabricated notification delivery status or booking data. Public pages use horizontal navigation; desktop workspace defaults to a compact green icon rail, with expanded and hidden modes stored per role/browser. Mobile retains its menu and Escape handling. The existing illustration is reused rather than introducing unverified facility photographs.

## Deployment (WSL)

1. Confirm main is clean and up to date. Create `v11-release`. Apply patch with `git apply --check` first.
2. Commit and push branch. Wait for the exact-commit GitHub Actions workflow to pass; the existing workflow filename is `pawcare-v8-ci.yml`, display name V11. Cloud tests include compiled Blade PHP lint, MySQL synthetic migration, cross-browser testing and sidebar mode/persistence checks.
3. Run `bash scripts/v11-deploy-preflight.sh` to check CI and image capacity. Production schema remains the 24 migrations from V9; if uncertain run existing `scripts/v10-check-schema.sh` with Railway connection variables. Do not migrate or build locally for this presentation update.
4. Merge fast-forward to main and push once; inspect Vercel deployment and verify home, dashboard, booking, reminders and authenticated menu on mobile and desktop. If runtime fails, roll back to the last working Vercel deployment; no database rollback.

## Validation limitations

PHP lint, JS syntax, JSON/YAML parse and patch application checked. Laravel dependencies not installed in authoring environment; cloud CI not executed here. Chromium synthetic fixture could not be navigated due to environment policy. No actual production deployment, visual score, WCAG certification or email delivery validation claimed. Existing notification and scheduler implementation unchanged; this update does not fix an inactive scheduler or prior backend errors.
