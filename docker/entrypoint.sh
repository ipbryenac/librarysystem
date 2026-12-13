#!/bin/sh

set -eu

cd /var/www/html

# Render exposes the public URL; fall back to it when APP_URL is not supplied.
if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"

# Render Free has an ephemeral filesystem, so a per-boot key is acceptable for
# the demo. Set APP_KEY explicitly if you ever attach persistent storage.
if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="$(php artisan key:generate --show --no-ansi)"
fi

# Resolve the SQLite file to an absolute path and create it on first boot.
DB_PATH="${DB_DATABASE:-database/database.sqlite}"
case "$DB_PATH" in
    /*) ;;
    *) DB_PATH="/var/www/html/$DB_PATH" ;;
esac

DB_DIR="$(dirname "$DB_PATH")"
mkdir -p "$DB_DIR"
[ -f "$DB_PATH" ] || touch "$DB_PATH"
export DB_DATABASE="$DB_PATH"

# Writable runtime directories for php-fpm (runs as www-data).
mkdir -p \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache "$DB_DIR"

# Nginx listens on the single port Render routes public traffic to.
PORT="${PORT:-10000}"
sed "s/__PORT__/${PORT}/g" /etc/nginx/nginx.conf.template > /etc/nginx/nginx.conf

# Apply schema changes, then refresh the idempotent demo dataset. The seeder
# never replaces existing passwords or existing loan records.
php artisan migrate --force --no-interaction

if [ "${SEED_DATABASE:-true}" = "true" ]; then
    php artisan db:seed --force --no-interaction
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data storage bootstrap/cache "$DB_DIR"

exec /usr/bin/supervisord -c /etc/supervisord.conf
