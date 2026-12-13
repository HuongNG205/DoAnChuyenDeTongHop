#!/bin/sh
set -e
cd /var/www

DATA=/var/www/data          # volume giữ APP_KEY và cờ "đã seed"
mkdir -p "$DATA"
chown www-data:www-data "$DATA"

# Tự tạo APP_KEY nếu .env.docker để trống, giữ nguyên qua các lần khởi động lại
if [ -z "$APP_KEY" ]; then
    [ -f "$DATA/app.key" ] || echo "base64:$(head -c 32 /dev/urandom | base64)" > "$DATA/app.key"
    export APP_KEY="$(cat "$DATA/app.key")"
fi

chown -R www-data:www-data storage bootstrap/cache

if [ "$1" = "php-fpm" ] && [ "${AUTO_MIGRATE:-true}" = "true" ]; then
    echo ">>> migrate"
    runuser -u www-data -- php artisan migrate --force

    if [ "${AUTO_SEED:-false}" = "true" ] && [ ! -f "$DATA/.seeded" ]; then
        echo ">>> seed dữ liệu giả (chỉ một lần)"
        runuser -u www-data -- php artisan db:seed --force
        touch "$DATA/.seeded"
    fi
fi

exec "$@"
