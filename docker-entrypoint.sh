#!/bin/sh
set -e

# Listen on the port the platform gives us (default 3000)
PORT="${PORT:-3000}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

cd /var/www/html
php artisan storage:link || true
php artisan migrate --force || echo "WARNING: migrate failed. Check the DB_ variables."

# Set RUN_SEED=true for the FIRST deploy only (adds categories, sample products, sample users), then remove it
if [ "${RUN_SEED}" = "true" ]; then
    php artisan db:seed --force || echo "WARNING: seeding failed or was already done."
fi

chown -R www-data:www-data storage bootstrap/cache
exec apache2-foreground