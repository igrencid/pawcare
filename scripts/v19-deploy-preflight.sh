#!/usr/bin/env bash
# Read-only; local QA evidence is separate from this check.
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
for cmd in git vercel; do command -v "$cmd" >/dev/null; done
[ "$(git branch --show-current)" = v19-development ] || { echo 'FAIL: expected v19-development'; exit 1; }
[ -z "$(git status --porcelain)" ] || { echo 'FAIL: working tree dirty'; exit 1; }
sha=$(git rev-parse HEAD)
remote=$(git ls-remote origin refs/heads/v19-development | awk '{print $1}')
[ "$sha" = "$remote" ] || { echo 'FAIL: remote differs'; exit 1; }
echo "PASS: clean synced branch $sha"
[ -z "$(git ls-files -- 'backups/' '*.sql' '*.sql.gz')" ] || { echo 'FAIL: tracked backup'; exit 1; }
for rule in 'backups/' '**/*.sql' '**/*.sql.gz'; do grep -Fxq "$rule" .dockerignore || { echo "FAIL: missing docker ignore $rule"; exit 1; }; done
echo 'PASS: backup exclusion rules'
images=$(vercel vcr image ls dockerfile 2>&1) || { echo 'FAIL: registry listing'; exit 1; }
count=$(printf '%s\n' "$images" | grep -Ec '^[[:space:]]*image_' || true)
[[ "$count" -gt 0 && "$count" -lt 49 ]] || { echo "FAIL: registry count $count; verify dashboard and retain active/rollback images"; exit 1; }
echo "PASS: $count listed registry images (historical cap 50; check dashboard for pagination)"
echo 'Preflight only: QA, browser, sandbox, worker, backup/restore, and production schema are separate release gates.'
