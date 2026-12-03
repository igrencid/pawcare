#!/usr/bin/env bash
# Read-only verification; no schema changes, no data dumps, no local application build.
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
: "${RAILWAY_DB_HOST:?Set RAILWAY_DB_HOST}" "${RAILWAY_DB_PORT:?Set RAILWAY_DB_PORT}" "${RAILWAY_DB_NAME:?Set RAILWAY_DB_NAME}" "${RAILWAY_DB_USER:?Set RAILWAY_DB_USER}"
read -r -s -p 'Railway database password: ' MYSQL_PWD; printf '\n'
[ -n "$MYSQL_PWD" ] || exit 1
export MYSQL_PWD
trap 'unset MYSQL_PWD' EXIT
query(){ docker run --rm -e MYSQL_PWD mysql:8.4 mysql --connect-timeout=10 --ssl-mode=REQUIRED -h "$RAILWAY_DB_HOST" -P "$RAILWAY_DB_PORT" -u "$RAILWAY_DB_USER" -D "$RAILWAY_DB_NAME" --batch --skip-column-names -e "$1"; }
actual=$(query 'SELECT migration FROM migrations ORDER BY migration;')
expected=$(find database/migrations -maxdepth 1 -type f -name '*.php' -printf '%f\n' | sed 's/\.php$//' | LC_ALL=C sort)
missing=$(comm -23 <(printf '%s\n' "$expected") <(printf '%s\n' "$actual" | LC_ALL=C sort))
if [ -n "$missing" ];then printf 'Missing migration(s):\n%s\n' "$missing" >&2; exit 1; fi
[ "$(query "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('personal_reminders','email_delivery_records','email_provider_events','business_settings','booking_audit_events','service_reviews','monitoring_photos','notification_outbox','payment_events');")" = 9 ] || { echo 'V8/V9 tables missing; do not deploy.' >&2; exit 1; }
[ "$(query "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='personal_reminders' AND column_name IN ('revision','calendar_event_id','calendar_sync_state');")" = 3 ] || { echo 'V8/V9 reminder columns missing; do not deploy.' >&2; exit 1; }
printf 'PASS: all %s source migrations recorded; core V8/V9 tables and reminder columns available.\n' "$(printf '%s\n' "$expected" | wc -l)"
