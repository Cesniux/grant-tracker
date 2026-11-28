#!/bin/sh
# Prepares storage and caches, then runs the container's command.
# The web server runs migrations on start; the worker and scheduler run as www-data.
set -e

cd /var/www/html

mkdir -p storage/app/private storage/app/public \
    storage/framework/cache/data storage/framework/sessions storage/framework/views \
    storage/logs
chown -R www-data:www-data storage bootstrap/cache

as_app_user() {
    runuser -u www-data -- "$@"
}

as_app_user php artisan config:cache
as_app_user php artisan route:cache
as_app_user php artisan view:cache

if [ "$1" = "apache2-foreground" ]; then
    if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
        as_app_user php artisan migrate --force
    fi
    exec "$@"
fi

exec runuser -u www-data -- "$@"
