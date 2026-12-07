# V19 release candidate — base bb55eae

Apply this cumulative follow-up only to bb55eaec1894d4dbd57a0a390080e59545c0464b (not to V18). Existing V19 foundation remains intact.

Added refund review and execution ledger, manual evidence and provider reconciliation, finance authorization, optional Midtrans API (disabled by default), operational task snapshots, additional built-in features, shared occupancy, no-show, email verification, reports and UI updates. Refund amounts require documented approval; no automatic cancellation percentage is imposed. Emergency care remains mandatory. Existing booking snapshots are preserved. Existing duplicate custom facility names are not automatically merged. Configure PAWCARE_FINANCE_MANAGER_IDS with actual authorized admin IDs before production; PAWCARE_REFUND_API_ENABLED=false until sandbox verification. Existing externally processed refunds without ledger evidence require reconciliation.

Run `bash scripts/v19-local-qa.sh` in local Docker only. It runs SQLite tests, verifies local MySQL host/name, backs up outside Git, migrates local database and compiles templates/routes. Never run this script against production. Static PHP and JS checks do not substitute for runtime tests.

Not certified production-ready: new PHPUnit/MySQL migrations, browser scenarios, concurrent bookings and refund provider sandbox must pass. Paid stay extension, automatic late charges, full grooming before/after photo workflow and detailed policy configuration are not fully implemented. No production deployment performed.
