#!/bin/sh
# Läuft bei jedem Start des App-Containers, danach startet Apache.
set -e

# App-Schlüssel beim ersten Start erzeugen und im Volume ablegen,
# damit er Neustarts und Updates überlebt.
KEY_FILE=storage/app/app_key
if [ -z "$APP_KEY" ]; then
    [ -f "$KEY_FILE" ] || php artisan key:generate --show > "$KEY_FILE"
    export APP_KEY="$(cat "$KEY_FILE")"
fi

php artisan config:cache
php artisan migrate --force --seed   # Seeder schreibt nur in eine leere Datenbank

exec "$@"
