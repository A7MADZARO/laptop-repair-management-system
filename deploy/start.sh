#!/bin/sh
set -eu
: "${APP_KEY:?}" "${APP_URL:?}" "${DB_HOST:?}" "${DB_DATABASE:?}" "${DB_USERNAME:?}" "${DB_PASSWORD:?}"
php artisan migrate --force
php artisan repair:initialize
php artisan schedule:work &
exec apache2-foreground
