#!/bin/sh
# Everything that must be kept is in the /data volume:
#   /data/.env              configuration (created from .env.example the first time, with a new APP_KEY)
#   /data/database.sqlite   database
#   /data/storage           attachments, logs, Linxo Chrome profile...
set -e
cd /var/www/html

as_www() {
    setpriv --reuid=www-data --regid=www-data --init-groups "$@"
}

mkdir -p /data/storage/app/public /data/storage/framework/cache/data /data/storage/framework/sessions \
    /data/storage/framework/views /data/storage/logs bootstrap/cache

if [ ! -f /data/.env ]; then
    echo "Creating /data/.env from .env.example: edit it, then restart the container."
    sed -e "s/^APP_ENV=.*/APP_ENV=production/" .env.example > /data/.env
fi
[ -f "$DB_DATABASE" ] || touch "$DB_DATABASE"
chown -R www-data:www-data /data bootstrap/cache

if ! grep -Eq '^APP_KEY=.+' /data/.env; then
    # The key also encrypts the saved Linxo passwords: never change it afterwards
    echo "Generating APP_KEY in /data/.env"
    as_www php artisan key:generate --force
fi

if [ "${RUN_MIGRATIONS:-0}" = "1" ]; then
    as_www php artisan migrate --force
    as_www php artisan storage:link 2>/dev/null || true
fi
as_www php artisan config:cache
as_www php artisan view:cache

# Apache starts as root then switches to www-data, the other commands run as www-data
if [ "$1" = "apache2-foreground" ]; then
    exec "$@"
fi
export HOME=/tmp
exec setpriv --reuid=www-data --regid=www-data --init-groups "$@"
