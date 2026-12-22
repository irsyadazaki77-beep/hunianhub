#!/usr/bin/env sh
set -e

PORT="${PORT:-8080}"

mkdir -p storage/app/public storage/app/private/ktp storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

# Ensure SQLite file exists if SQLite connection is used
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_PATH="${DB_DATABASE:-database/database.sqlite}"
    mkdir -p "$(dirname "$DB_PATH")"
    if [ ! -f "$DB_PATH" ]; then
        touch "$DB_PATH"
    fi
fi

php artisan storage:link --force || true
php artisan config:clear
php artisan migrate --force

# Seed initial demo data if database has no users yet
if [ "${AUTO_SEED_DEMO:-true}" = "true" ]; then
    USER_COUNT=$(php -r 'require "vendor/autoload.php"; $app=require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();' 2>/dev/null || echo "1")
    if [ "$USER_COUNT" = "0" ]; then
        php artisan db:seed --force || true
    fi
fi

php artisan config:cache
php artisan view:cache

exec php artisan serve --host=0.0.0.0 --port="$PORT"
