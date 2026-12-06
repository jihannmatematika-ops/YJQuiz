#!/bin/sh
set -e

export PORT="${PORT:-80}"

envsubst '${PORT}' < /etc/nginx/http.d/default.conf.template > /etc/nginx/http.d/default.conf

php artisan config:clear
php artisan route:clear
php artisan view:clear

exec /usr/bin/supervisord -c /etc/supervisord.conf
