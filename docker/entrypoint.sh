#!/bin/sh
# Prepares the Laravel app inside the container, then runs the given command.
set -e
cd /var/www/html

if [ "$RUN_SETUP" = "1" ] && [ ! -f vendor/autoload.php ]; then
    echo "Installation des dépendances PHP (première fois, quelques minutes)…"
    composer install --no-interaction --prefer-dist --no-progress
fi

# One APP_KEY shared by every container, kept in storage/ between restarts.
if [ -z "$APP_KEY" ]; then
    if [ ! -f storage/app/.app_key ]; then
        php -r 'echo "base64:".base64_encode(random_bytes(32));' > storage/app/.app_key
    fi
    APP_KEY=$(cat storage/app/.app_key)
    export APP_KEY
fi

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache 2>/dev/null || true
chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

if [ "$RUN_SETUP" = "1" ]; then
    php artisan migrate --force
    if [ -n "$ADMIN_EMAIL" ] && [ -n "$ADMIN_PASSWORD" ]; then
        php artisan admin:create "$ADMIN_EMAIL" --password="$ADMIN_PASSWORD"
    fi
fi

exec "$@"
