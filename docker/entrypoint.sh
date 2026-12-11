#!/bin/sh
set -e

mkdir -p /var/www/html/storage/ratelimit || true
chown -R www-data:www-data /var/www/html/storage || true
chmod -R u+rwX,g+rwX /var/www/html/storage || true

exec "$@"
