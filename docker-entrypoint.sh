#!/bin/sh
set -e

# Listen on the port the platform gives us (default 3000)
PORT="${PORT:-3000}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf
a2enconf servername > /dev/null

cd /var/www/html

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
touch storage/logs/laravel.log
chown -R www-data:www-data storage bootstrap/cache

echo "--- startup check (no secrets are printed) ---"
echo "APP_ENV=${APP_ENV:-<NOT SET>}  APP_DEBUG=${APP_DEBUG:-<NOT SET>}  LOG_CHANNEL=${LOG_CHANNEL:-<NOT SET>}"
if [ -z "${APP_KEY}" ]; then
    echo "PROBLEM: APP_KEY is NOT set"
else
    echo "APP_KEY is set (length ${#APP_KEY}, starts with: $(echo "${APP_KEY}" | cut -c1-7))"
fi
echo "DB_CONNECTION=${DB_CONNECTION:-<NOT SET>}  DB_HOST=${DB_HOST:-<NOT SET>}  DB_PORT=${DB_PORT:-<NOT SET>}  DB_DATABASE=${DB_DATABASE:-<NOT SET>}"
echo "SESSION_DRIVER=${SESSION_DRIVER:-<NOT SET>}  CACHE_STORE=${CACHE_STORE:-<NOT SET>}"
echo "-----------------------------------------------"

php artisan storage:link || true
php artisan migrate --force || echo "WARNING: migrate failed. Check the DB_ variables."

# Set RUN_SEED=true for the FIRST deploy only (adds categories, sample products, sample users), then remove it
if [ "${RUN_SEED}" = "true" ]; then
    php artisan db:seed --force || echo "WARNING: seeding failed or was already done."
fi

chown -R www-data:www-data storage bootstrap/cache
tail -n 0 -F storage/logs/laravel.log &

exec apache2-foreground