#!/usr/bin/env bash
set -e

# Render (and most PaaS) inject the port to listen on via $PORT.
PORT="${PORT:-8080}"
sed -ri "s/^Listen 80$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure a VALID Laravel app key. Some platforms inject a random value that is
# not in Laravel's required "base64:" 32-byte format, which causes HTTP 500 on
# every request that touches cookies/sessions. Regenerate a valid one in-process.
case "${APP_KEY}" in
    base64:*) : ;;                       # already valid, keep it
    *) export APP_KEY="$(php artisan key:generate --show)" ;;
esac

# Cache config/routes/views for production performance
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

# Run migrations. Seed only on first deploy (empty database).
php artisan migrate --force || true

USERS_COUNT=$(php artisan tinker --execute="echo \DB::table('users')->count();" 2>/dev/null | tail -n1 | tr -d '[:space:]')
if [ "${USERS_COUNT}" = "0" ]; then
    echo "Empty database detected — seeding initial data..."
    php artisan db:seed --force || true
fi

php artisan storage:link || true

exec apache2-foreground
