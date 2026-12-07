#!/usr/bin/env bash
# Read-only schema check. Modes: before (V17 baseline, no partial V19), after (all migrations).
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
mode=${1:-before}
[[ "$mode" = before || "$mode" = after ]] || { echo 'Usage: script before|after'; exit 2; }
command -v docker >/dev/null
command -v python3 >/dev/null
read -r -p 'Railway host [altaria.proxy.rlwy.net]: ' dbhost </dev/tty; dbhost=${dbhost:-altaria.proxy.rlwy.net}
read -r -p 'Railway port [27667]: ' dbport </dev/tty; dbport=${dbport:-27667}
read -r -p 'Railway database [railway]: ' dbname </dev/tty; dbname=${dbname:-railway}
read -r -p 'Railway username [root]: ' dbuser </dev/tty; dbuser=${dbuser:-root}
read -r -s -p 'Railway password: ' MYSQL_PWD </dev/tty; echo >&2
export MYSQL_PWD
trap 'unset MYSQL_PWD' EXIT
sql="SELECT CONCAT('M:',migration) FROM migrations; SELECT CONCAT('T:',table_name) FROM information_schema.tables WHERE table_schema=DATABASE(); SELECT CONCAT('C:',table_name,'.',column_name) FROM information_schema.columns WHERE table_schema=DATABASE();"
result=$(docker run --rm -i -e MYSQL_PWD mysql:8.4 mysql --ssl-mode=REQUIRED --connect-timeout=10 --batch --skip-column-names -h "$dbhost" -P "$dbport" -u "$dbuser" "$dbname" -e "$sql")
unset MYSQL_PWD
python3 - "$mode" "$result" <<'PY'
import pathlib,sys
mode=sys.argv[1]; actual=set(sys.argv[2].splitlines())
expected={"M:"+p.stem for p in pathlib.Path('database/migrations').glob('*.php')}
new={x for x in expected if '_v19_' in x}
if len(new)!=4: sys.exit('FAIL: expected four V19 migrations; inspect release scope')
base={'T:'+x for x in ('facilities','facility_service','business_audit_events','services','bookings','pets','users')}
base|={'C:services.package_capabilities','C:bookings.package_snapshot'}
cols={'facilities':'feature_key','services':'service_mode max_weight_kg allowed_cat_class','bookings':'payment_consented_at payment_consent_version service_started_at no_show_at','pets':'weight_kg','refund_requests':'id booking_id user_id reviewed_by status reason paid_amount review_note reviewed_at created_at updated_at approved_amount execution_method provider_payment_type refund_key destination_encrypted approved_at processing_at completed_at','refund_transactions':'id refund_request_id actor_id method reference amount proof_encrypted proof_mime confirmed_at created_at updated_at','booking_tasks':'id booking_id task_date task_key title status completed_by note resolved_at created_at updated_at'}
objects={'T:'+x for x in ('refund_requests','refund_transactions','booking_tasks')}
objects|={'C:'+t+'.'+c for t,cs in cols.items() for c in cs.split()}
required=base|(expected-new) if mode=='before' else base|expected|objects
missing=required-actual
unexpected=(new|objects)&actual if mode=='before' else set()
for x in sorted(missing): print('MISSING:',x)
for x in sorted(unexpected): print('UNEXPECTED V19 object:',x)
if missing or unexpected: sys.exit('FAIL: schema mismatch; do not migrate automatically')
print('PASS:',mode,'schema inventory. No changes made. Indexes, data integrity and restore capability not certified.')
PY
