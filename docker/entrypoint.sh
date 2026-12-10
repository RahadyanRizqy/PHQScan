#!/usr/bin/env sh
set -eu
cd /var/www/html
if [ "${1:-}" != "php-fpm" ]; then
    exec "$@"
fi
mkdir -p \
    storage/app/private \
    storage/app/public/tickets \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
if [ ! -L public/storage ]; then
    rm -rf public/storage
    php artisan storage:link --no-interaction
fi
php artisan config:clear --no-interaction
php artisan route:clear --no-interaction
php artisan view:clear --no-interaction
if [ -z "${APP_KEY:-}" ]; then
    echo "[ERROR] APP_KEY is required." >&2
    exit 1
fi
if [ "${DB_CONNECTION:-mysql}" = "mysql" ]; then
    DB_HOST_VAL="${DB_HOST:-db}"
    DB_PORT_VAL="${DB_PORT:-3306}"
    echo "[PHQScan] Waiting for MySQL at ${DB_HOST_VAL}:${DB_PORT_VAL}..."
    ATTEMPTS=0
    until php -r '
        $host = getenv("DB_HOST") ?: "db";
        $port = getenv("DB_PORT") ?: "3306";
        $db = getenv("DB_DATABASE") ?: "phqscan";
        $user = getenv("DB_USERNAME") ?: "phqscan";
        $pass = getenv("DB_PASSWORD") ?: "";
        try {
            new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
            exit(0);
        } catch (Throwable $e) {
            exit(1);
        }
    '; do
        ATTEMPTS=$((ATTEMPTS + 1))
        if [ "$ATTEMPTS" -ge 30 ]; then
            echo "[ERROR] MySQL did not become ready within 60 seconds." >&2
            exit 1
        fi
        sleep 2
    done
    echo "[PHQScan] MySQL is ready."
fi
if [ "${AUTO_MIGRATE:-true}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi
if [ "${AUTO_SEED:-true}" = "true" ]; then
    ADMIN_SEED_PASSWORD="${ADMIN_SEED_PASSWORD:-}" php artisan db:seed --force --no-interaction
fi
php artisan optimize --no-interaction
chown -R www-data:www-data storage bootstrap/cache
exec "$@"
