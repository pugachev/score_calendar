#!/bin/sh
# コンテナの起動時に毎回実行される
set -e
cd /var/www/html

as_web() { setpriv --reuid=www-data --regid=www-data --init-groups "$@"; }

if [ -z "$APP_KEY" ]; then
    echo "APP_KEY が空です。.env.production に設定してください。" >&2
    exit 1
fi

mkdir -p /data/backups
chown www-data:www-data /data /data/backups
chmod 700 /data /data/backups
as_web touch "$DB_DATABASE"

as_web php artisan migrate --force
as_web php artisan config:cache
as_web php artisan route:cache
as_web php artisan view:cache

exec apache2-foreground
