#!/bin/sh
set -e

PORT="${PORT:-8080}"
echo "Configuring Apache to listen on port ${PORT}..."
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

cd /var/www/html

# Ensure required writable storage directories exist (also supports freshly mounted Railway Volumes)
mkdir -p \
    storage/app/public/hero \
    storage/app/public/items \
    storage/app/public/avatars \
    storage/app/public/payments \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Sync tracked default hero & catalog images into storage/app/public if missing
if [ -d /var/www/html/resources/seed-assets ]; then
    (
        cd /var/www/html/resources/seed-assets
        find . -type f | while IFS= read -r file; do
            rel="${file#./}"
            dest="/var/www/html/storage/app/public/${rel}"
            if [ ! -f "$dest" ]; then
                mkdir -p "$(dirname "$dest")"
                cp "$file" "$dest"
            fi
        done
    )
fi

# Ensure public/storage symlink points to storage/app/public
rm -rf /var/www/html/public/storage
php artisan storage:link --no-interaction

# Ensure Apache (www-data) owns storage & bootstrap cache
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R ug+rwX /var/www/html/storage /var/www/html/bootstrap/cache

# Clear any stale cached files before runtime config/migrate
php artisan optimize:clear || true

# Wait briefly for Railway MySQL/DB service to finish booting
ATTEMPTS=0
until php -r '
    require "/var/www/html/vendor/autoload.php";
    $app = require "/var/www/html/bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    Illuminate\Support\Facades\DB::connection()->getPdo();
' 2>/dev/null; do
    ATTEMPTS=$((ATTEMPTS + 1))
    if [ "$ATTEMPTS" -ge 15 ]; then
        echo "Database connection check reached 30s limit; proceeding to migrate..."
        break
    fi
    echo "Waiting for database connection (${ATTEMPTS}/15)..."
    sleep 2
done

# Run database migrations safely
php artisan migrate --force --no-interaction

# Auto-seed initial Pack & Pitch catalog, categories, articles, and accounts if users table is empty
if [ "${AUTO_SEED_IF_EMPTY:-true}" = "true" ]; then
    USER_COUNT=$(php -r '
        require "/var/www/html/vendor/autoload.php";
        $app = require "/var/www/html/bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        echo (int) \App\Models\User::count();
    ' 2>/dev/null || echo "0")

    if [ "$USER_COUNT" = "0" ]; then
        echo "Empty users table detected; running initial database seeder..."
        php artisan db:seed --force --no-interaction
    fi
fi

# Warm production caches
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground
