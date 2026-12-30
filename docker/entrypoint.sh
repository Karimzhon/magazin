#!/bin/sh
set -e

KEY_FILE=/data/app.key

# Ключ и база лежат в томе /data и переживают пересборку контейнера.
if [ ! -s "$KEY_FILE" ]; then
    php artisan key:generate --show > "$KEY_FILE"
fi

APP_KEY=$(cat "$KEY_FILE")
export APP_KEY

touch "$DB_DATABASE"
php artisan migrate --force
php artisan admin:create

exec "$@"
