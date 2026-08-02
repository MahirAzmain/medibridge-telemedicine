#!/bin/sh
set -eu

app_port="${PORT:-10000}"
sed -ri "s/^Listen [0-9]+$/Listen ${app_port}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${app_port}>/" /etc/apache2/sites-available/000-default.conf

php artisan package:discover --ansi
php artisan migrate --force

if [ "${SEED_DEMO:-false}" = "true" ]; then
    php artisan db:seed --force
fi

php artisan optimize
exec apache2-foreground
