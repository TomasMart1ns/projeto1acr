#!/bin/sh
set -e

cd /var/www/html

php artisan config:clear
php artisan migrate --force
php artisan storage:link 2>/dev/null || true
php artisan optimize

exec apache2-foreground
