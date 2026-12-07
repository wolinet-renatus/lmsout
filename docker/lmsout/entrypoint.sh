#!/bin/sh
set -e

cd /var/www/html

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public storage/app/private storage/app/backups bootstrap/cache
rm -f bootstrap/cache/*.php
php artisan package:discover --ansi --no-interaction >/dev/null 2>&1 || true
chown -R www-data:www-data storage bootstrap/cache

if [ ! -L public/storage ]; then
  php artisan storage:link --no-interaction >/dev/null 2>&1 || true
fi

if [ "${LMSOUT_RUN_MIGRATIONS:-false}" = "true" ]; then
  php artisan migrate --force --no-interaction
fi

exec "$@"
