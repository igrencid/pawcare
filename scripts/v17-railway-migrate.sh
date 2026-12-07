#!/usr/bin/env bash
# Run from WSL on the exact, CI-passed v17-release commit.
# The production database is selected explicitly; no local .env or Vercel fallback.
set -euo pipefail
cd "$(git rev-parse --show-toplevel)"
bash scripts/v17-deploy-preflight.sh
command -v docker >/dev/null
command -v gzip >/dev/null
command -v sha256sum >/dev/null
printf '%s\n' 'Verify these values in the CURRENT Railway production service. Do not paste secrets into chat.'
read -r -p 'Railway production DB_HOST: ' DB_HOST
read -r -p 'DB_PORT: ' DB_PORT
read -r -p 'DB_DATABASE: ' DB_DATABASE
read -r -p 'DB_USERNAME: ' DB_USERNAME
[[ "$DB_HOST" =~ ^[a-zA-Z0-9.-]+$ && "$DB_HOST" != localhost && "$DB_HOST" != db && "$DB_HOST" != 127.* && "$DB_PORT" =~ ^[0-9]{1,5}$ && "$DB_DATABASE" =~ ^[a-zA-Z0-9_]+$ && -n "$DB_USERNAME" ]] || { echo 'Invalid or local target; stopped.' >&2; exit 1; }
read -r -s -p 'Railway DB_PASSWORD: ' DB_PASSWORD; printf '\n'
[[ -n "$DB_PASSWORD" ]] || exit 1
export DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD
export MYSQL_PWD="$DB_PASSWORD"
trap 'unset DB_PASSWORD MYSQL_PWD' EXIT
read -r -p "Type BACKUP $DB_HOST/$DB_DATABASE to confirm the target: " confirm
[[ "$confirm" == "BACKUP $DB_HOST/$DB_DATABASE" ]] || exit 1
umask 077
backupdir="$HOME/pawcare-backups"
mkdir -p "$backupdir"
backup="$backupdir/pawcare-before-v17-$(date +%Y%m%d-%H%M%S).sql.gz"
partial="$backup.partial"
if ! docker run --rm -e MYSQL_PWD mysql:8.4 mysqldump --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USERNAME" --single-transaction --quick --hex-blob --no-tablespaces --set-gtid-purged=OFF --databases "$DB_DATABASE" | gzip > "$partial"; then
  rm -f "$partial"; echo 'Backup failed; migration not started.' >&2; exit 1
fi
gzip -t "$partial"
[[ -s "$partial" ]] || { echo 'Backup is empty.' >&2; exit 1; }
mv "$partial" "$backup"
sha256sum "$backup" > "$backup.sha256"
printf 'Backup: %s\n' "$backup"
# A checksum is not a successful restore rehearsal. Restore into a separate database first.
printf '%s\n' 'Verify the backup can be restored into an isolated clone before applying production schema changes.'
read -r -p 'Type MIGRATE V17 only after a successful isolated restore rehearsal: ' confirm
[[ "$confirm" == 'MIGRATE V17' ]] || { echo 'Migration skipped. Backup retained.'; exit 0; }
sha=$(git rev-parse --short HEAD)
image="pawcare-v17-migrator:$sha"
docker build -f Dockerfile.worker -t "$image" .
run_artisan(){ docker run --rm -e APP_ENV=production -e APP_DEBUG=false -e DB_CONNECTION=mysql -e DB_HOST -e DB_PORT -e DB_DATABASE -e DB_USERNAME -e DB_PASSWORD "$image" php artisan "$@"; }
run_artisan migrate:status
run_artisan migrate --force
run_artisan migrate:status
printf '%s\n' 'Migration completed. Review the output before merging main. Do not run migrate:rollback on production for a web rollback.'
