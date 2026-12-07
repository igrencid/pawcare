# PawCare V18 — workflow, visual consistency and operational visibility

Base: V17 full source + V17.0.1 Blade hotfix + V17.0.2 workflow cleanup (expected user branch commit `71e936f`). Apply with `git apply --check` before modifying the repository. No schema migration is introduced. Existing V17 schema must already be present in Railway.

## Scope

- Shared admin form/choice/empty-state/record/filter/calendar styles based on existing V14 design tokens; no external UI dependency or new animation library.
- Service editor: selected-facility count, search, optional ordering, nonactive assigned facilities retained, contextual digital benefits, validated whole-rupiah prices, preview of name, illustration, rate/unit and selected benefit counts. Existing Day Care name-based classification is retained to avoid changing old booking semantics.
- Master facilities: server-side filters and paginated disclosure-based editing, existing authorization retained.
- Business settings: grouped into identity/contact, operating hours/capacity, public content, policies. Same save endpoint and validation.
- Agenda: date and type/status filters, monthly calendar, dated action counts (not occupancy) and daily booking list. Three grouped aggregate queries for monthly actions; no per-day queries.
- Audit: date, operator/object and module filter; human-readable actions, original read-only details.
- Dashboard: tonight's reserved overnight capacity, excluding Day Care and checkout day; replace duplicate navigation block. Reports: status distribution, original CSV/print behavior retained.
- Customer: separate Hotel/Day Care/Grooming selection, preserve selected catalog package, distinct physical/digital benefits, booking header before benefit/health summary. No changes to payment amount calculations for existing bookings, safety alerts, notification sending, reservation state transitions, or external integrations.

## QA

New Laravel integration tests and Playwright interaction tests in CI. They use synthetic records only. Existing PHP, MySQL upgrade, compiled Blade, V10 responsive UI, and V15 motion regression gates remain enabled. New tests verify create/save/catalog display, pricing normalization, archived facilities, calendar counting, responsive dimensions, and Day Care deep links.

Local environment may not have Laravel dependencies or PHP database extensions. Full CI success is required before deployment. This is not a completed implementation of granular RBAC, seasonal tariffs, vouchers, notification template editor, or advanced retention/accounting; these require separate validated business rules and schema/integration work.

## Release

From V17.0.2 create `v18-release`, apply patch, commit, push, and watch exact CI. Vercel auto preview disabled for that branch to conserve registry. Run `bash scripts/v18-deploy-preflight.sh` and `bash scripts/v18-production-schema-check.sh`; verify endpoint matches Vercel production. No new migrations. Confirm active worker and production configuration separately. Fast-forward main only after these gates. Never reset the production DB. Manual backup is not performed by these scripts.
