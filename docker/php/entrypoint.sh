#!/bin/sh
set -e
mkdir -p /var/www/html/storage/framework/cache/data \
         /var/www/html/storage/framework/sessions \
         /var/www/html/storage/framework/testing \
         /var/www/html/storage/framework/views
chown -R www-data:www-data /var/www/html/storage/framework
chmod -R 775 /var/www/html/storage/framework
exec "$@"
