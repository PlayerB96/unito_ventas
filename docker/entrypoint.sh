#!/bin/sh
set -e

cd /var/www

# ---------------------------------------------------------------------------
# Bootstrap local SQLite + migraciones + seeders + syncs de reportes
# Controlado por env (default: todo habilitado).
# ---------------------------------------------------------------------------
BOOTSTRAP_MIGRATE="${BOOTSTRAP_MIGRATE:-true}"
BOOTSTRAP_SEED="${BOOTSTRAP_SEED:-true}"
BOOTSTRAP_SYNC="${BOOTSTRAP_SYNC:-true}"

db_file="${DB_DATABASE:-/var/www/database/database.sqlite}"

mkdir -p "$(dirname "$db_file")" storage/framework/{cache,sessions,views} storage/logs bootstrap/cache

if [ ! -f "$db_file" ]; then
    echo "Bootstrap: creando SQLite en ${db_file}"
    touch "$db_file"
fi

if [ "$BOOTSTRAP_MIGRATE" = "true" ]; then
    echo "Bootstrap: php artisan migrate --force"
    php artisan migrate --force --no-interaction
fi

if [ "$BOOTSTRAP_SEED" = "true" ]; then
    echo "Bootstrap: php artisan db:seed --force"
    php artisan db:seed --force --no-interaction
fi

if [ "$BOOTSTRAP_SYNC" = "true" ]; then
    echo "Bootstrap: php artisan reports:sync"
    # No bloquear el arranque si la red/LAN central no responde (máx. 90s).
    if ! timeout 90s php artisan reports:sync --no-interaction; then
        echo "Bootstrap: reports:sync falló o agotó tiempo (se continúa; reintentar luego con artisan)." >&2
    fi
fi

exec docker-php-entrypoint "$@"
