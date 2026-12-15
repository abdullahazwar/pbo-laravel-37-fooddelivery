#!/bin/sh
set -eu

PORT="${PORT:-8080}"
export PORT

DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"

echo "[entrypoint] Starting AntarRasa container on port ${PORT}..."

# 1. Ensure Railway Volume directories exist (critical on freshly mounted volumes)
mkdir -p \
    /var/www/html/database \
    /var/www/html/storage/app/public \
    /var/www/html/storage/app/private \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/cache/locks \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/testing \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

# 1b. Sync migrations, seeders, and factories when a Railway Volume is mounted on /var/www/html/database
if [ -d /opt/laravel-database ]; then
    rm -rf /var/www/html/database/migrations /var/www/html/database/seeders /var/www/html/database/factories
    cp -a /opt/laravel-database/migrations /var/www/html/database/migrations
    cp -a /opt/laravel-database/seeders /var/www/html/database/seeders
    cp -a /opt/laravel-database/factories /var/www/html/database/factories
fi

# 2. Ensure SQLite database file exists inside mounted volume
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ "$DB_FILE" != ":memory:" ]; then
    mkdir -p "$(dirname "$DB_FILE")"
    if [ ! -f "$DB_FILE" ]; then
        echo "[entrypoint] Creating SQLite database at ${DB_FILE}..."
        touch "$DB_FILE"
    fi
fi

# 3. Apply ownership and write permissions for PHP-FPM / Nginx (www-data)
chown -R www-data:www-data \
    /var/www/html/database \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

chmod -R 775 \
    /var/www/html/database \
    /var/www/html/storage \
    /var/www/html/bootstrap/cache

# 4. Validate critical production key
if [ "${APP_ENV:-production}" = "production" ] && [ -z "${APP_KEY:-}" ]; then
    echo "[entrypoint] ERROR: APP_KEY is not set! Set APP_KEY in Railway Variables (run: php artisan key:generate --show)." >&2
    exit 1
fi

# 5. Ensure public/storage symlink exists (run as root because /var/www/html/public is root-owned)
if [ ! -L /var/www/html/public/storage ]; then
    rm -rf /var/www/html/public/storage
    ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage
fi

# 6. Run migrations, optional/first-boot seeders, and Laravel caches as www-data
echo "[entrypoint] Running database migrations..."
su -s /bin/sh www-data -c "php artisan migrate --force --no-interaction"

if [ "${RUN_SEEDER:-false}" = "true" ]; then
    echo "[entrypoint] Running DatabaseSeeder..."
    su -s /bin/sh www-data -c "php artisan db:seed --force --no-interaction"
elif [ "${RUN_ADMIN_SEEDER:-false}" = "true" ]; then
    echo "[entrypoint] Running AdminSeeder..."
    su -s /bin/sh www-data -c "php artisan db:seed --class=AdminSeeder --force --no-interaction"
elif [ -n "${ADMIN_EMAIL:-}" ] && [ -n "${ADMIN_PASSWORD:-}" ]; then
    ADMIN_COUNT="$(su -s /bin/sh www-data -c "php -r 'require \"vendor/autoload.php\"; \$app = require \"bootstrap/app.php\"; \$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); echo App\\Models\\User::where(\"role\", \"admin\")->count();'" 2>/dev/null || echo "0")"
    if [ "$ADMIN_COUNT" = "0" ]; then
        echo "[entrypoint] No admin account found; bootstrapping AdminSeeder..."
        su -s /bin/sh www-data -c "php artisan db:seed --class=AdminSeeder --force --no-interaction"
    fi
fi

echo "[entrypoint] Caching Laravel config, routes, and views..."
su -s /bin/sh www-data -c "php artisan config:cache --no-interaction"
su -s /bin/sh www-data -c "php artisan route:cache --no-interaction"
su -s /bin/sh www-data -c "php artisan view:cache --no-interaction"

# Re-assert permissions on SQLite WAL/SHM files created during migrate/seed
chown -R www-data:www-data /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/database /var/www/html/storage /var/www/html/bootstrap/cache

# 7. Render Nginx config with Railway dynamic $PORT
envsubst '$PORT' < /etc/nginx/templates/default.conf.template > /etc/nginx/conf.d/default.conf
rm -f /etc/nginx/sites-enabled/default

# 8. Start PHP-FPM in background and Nginx in foreground
echo "[entrypoint] Launching PHP-FPM and Nginx on 0.0.0.0:${PORT}..."
php-fpm -D
exec nginx -g "daemon off;"
