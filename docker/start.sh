#!/usr/bin/env sh
set -e

mkdir -p \
    storage/app/public \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

php artisan package:discover --ansi
php artisan migrate --force
php artisan config:cache
php artisan view:cache
php artisan storage:link >/dev/null 2>&1 || true

(
    while true; do
        php artisan queue:work --tries=3 --sleep=3 --max-time=3600
        sleep 5
    done
) &

php artisan schedule:work &

exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
