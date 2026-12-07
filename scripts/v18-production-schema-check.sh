#!/usr/bin/env bash
# Read-only check against the PawCare Railway database. No migration or backup is run here.
set -euo pipefail
command -v docker >/dev/null || { echo 'Docker is required.' >&2; exit 1; }
read -r -p 'Railway host [altaria.proxy.rlwy.net]: ' dbhost </dev/tty
dbhost=${dbhost:-altaria.proxy.rlwy.net}
read -r -p 'Railway port [27667]: ' dbport </dev/tty
dbport=${dbport:-27667}
read -r -p 'Railway database [railway]: ' dbname </dev/tty
dbname=${dbname:-railway}
read -r -p 'Railway username [root]: ' dbuser </dev/tty
dbuser=${dbuser:-root}
read -r -s -p 'Railway password: ' MYSQL_PWD </dev/tty; echo >&2
export MYSQL_PWD
trap 'unset MYSQL_PWD' EXIT
sql="SELECT CONCAT((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('facilities','facility_service','business_audit_events')), ':', (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND ((table_name='services' AND column_name='package_capabilities') OR (table_name='bookings' AND column_name='package_snapshot'))), ':', (SELECT COUNT(*) FROM migrations WHERE migration='2026_12_10_000001_create_v17_facilities'));"
result=$(docker run --rm -i -e MYSQL_PWD mysql:8.4 mysql --connect-timeout=10 --batch --skip-column-names -h "$dbhost" -P "$dbport" -u "$dbuser" "$dbname" -e "$sql")
unset MYSQL_PWD
if [[ "$result" != '3:2:1' ]]; then
  printf 'FAIL: V17 schema (tables:columns:migration) = %s; expected 3:2:1. No changes made.\n' "$result" >&2
  exit 1
fi
printf 'PASS: V17 schema on %s/%s (3 tables, 2 columns, 1 migration).\n' "$dbhost" "$dbname"
