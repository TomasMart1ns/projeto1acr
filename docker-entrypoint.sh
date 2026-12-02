#!/bin/sh
set -e

rm -f /var/www/html/public/hot

cd /var/www/html

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

php artisan config:clear
php artisan migrate --force
php artisan storage:link 2>/dev/null || true
php artisan optimize

exec apache2-foreground
