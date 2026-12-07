#!/usr/bin/env bash
# Read-only preflight. Never migrate or deploy automatically.
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
for cmd in git gh vercel python3; do command -v "$cmd" >/dev/null || { echo "Missing $cmd" >&2; exit 1; }; done
[ -z "$(git status --porcelain)" ] || { echo 'Working tree must be clean.' >&2; exit 1; }
sha=$(git rev-parse HEAD)
branch=$(git branch --show-current)
if [ "$branch" != v18-release ]; then echo 'Run from v18-release before merging production.' >&2; exit 1; fi
remote=$(git ls-remote origin refs/heads/v18-release | awk '{print $1}')
[ "$remote" = "$sha" ] || { echo 'Push the exact V18 commit first.' >&2; exit 1; }
ci=$(gh run list --branch "$branch" --commit "$sha" --workflow pawcare-v8-ci.yml --limit 5 --json headSha,status,conclusion,databaseId)
python3 - "$sha" "$ci" <<'PY'
import json,sys
runs=json.loads(sys.argv[2]); match=[r for r in runs if r['headSha']==sys.argv[1]]
if not match or match[0]['status']!='completed' or match[0]['conclusion']!='success': raise SystemExit('Latest exact-commit CI must be successful before release.')
print('PASS: exact-commit CI',match[0]['databaseId'])
PY
images=$(vercel vcr image ls dockerfile 2>&1) || { echo 'Registry listing failed; do not deploy.' >&2; exit 1; }
count=$(printf '%s\n' "$images" | grep -c 'image_' || true)
# Historical PawCare registry limit was 50; conservatively retain two slots.
if [ "$count" -ge 49 ]; then echo "Registry has $count images. Free unused slots while retaining active/rollback images." >&2; exit 1; fi
if [ "$count" -eq 0 ]; then echo 'Registry count is unverified; inspect dashboard manually.' >&2; exit 1; fi
echo "PASS: registry $count images (observed historical cap 50)"
echo 'Preflight only. V18 has no new schema migration. Run v18-production-schema-check.sh; verify actual worker heartbeat and hosting eligibility before merge.'
