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
# Attachments: writable by everyone, to copy files from the NAS share (SMB)
mkdir -p /data/storage/app/attachments
chmod -R a+rwX /data/storage/app/attachments 2>/dev/null || echo "Warning: chmod of the attachments failed (NAS file system)" >&2

if ! grep -Eq '^APP_KEY=.+' /data/.env; then
    # The key also encrypts the saved Linxo passwords: never change it afterwards
    echo "Generating APP_KEY in /data/.env"
    as_www php artisan key:generate --force
fi

# The web container migrates the database by default (RUN_MIGRATIONS=0 to disable)
WEB=0
[ "$1" = "apache2-foreground" ] && WEB=1
if [ "${RUN_MIGRATIONS:-$WEB}" = "1" ]; then
    as_www php artisan migrate --force
fi
as_www php artisan config:cache
# A view that can not be compiled must not prevent the application from starting
as_www php artisan view:cache || echo "Warning: view:cache failed, the views will be compiled on demand" >&2

# Apache starts as root then switches to www-data, the other commands run as www-data
if [ "$WEB" = "1" ]; then
    # Scheduled tasks (reminders, queue, daily Linxo import) in the same container (RUN_SCHEDULER=0 to disable)
    if [ "${RUN_SCHEDULER:-1}" = "1" ]; then
        (export HOME=/tmp; as_www php artisan schedule:work >> /data/storage/logs/scheduler.log 2>&1) &
    fi
    exec "$@"
fi
export HOME=/tmp
exec setpriv --reuid=www-data --regid=www-data --init-groups "$@"
