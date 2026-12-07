#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
docker compose build app
docker compose up -d --no-deps app
docker compose exec -T app composer install --prefer-dist --no-interaction --no-progress
docker compose exec -T app php artisan config:clear
docker compose exec -T app sh -lc 'APP_ENV=testing DB_CONNECTION=sqlite DB_DATABASE=:memory: DB_URL= CACHE_STORE=array SESSION_DRIVER=array MAIL_MAILER=array QUEUE_CONNECTION=sync vendor/bin/phpunit'
docker compose exec -T app php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); $c=Illuminate\Support\Facades\DB::connection(); if ($c->getDriverName()!=="mysql" || $c->getConfig("host")!=="db" || $c->getDatabaseName()!=="pawcare" || !empty(config("database.connections.mysql.url"))) {fwrite(STDERR,"ABORT: expected local Docker db/pawcare only.\n");exit(1);} echo "LOCAL DATABASE VERIFIED\n";'
umask 077
mkdir -p "$HOME/pawcare-backups"
backup="$HOME/pawcare-backups/before-v19-rc-$(date +%Y%m%d-%H%M%S).sql"
docker compose exec -T db sh -ec 'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump -u "$MYSQL_USER" --single-transaction --no-tablespaces "$MYSQL_DATABASE"' > "$backup"
test -s "$backup"
echo "Backup: $backup"
docker compose exec -T app php artisan migrate --force
docker compose exec -T app php artisan pawcare:release-check
docker compose exec -T app php artisan view:cache
docker compose exec -T app php artisan route:cache
docker compose exec -T app php artisan optimize:clear
echo 'Local automated checks passed. External payment, browser and production checks remain mandatory.'
