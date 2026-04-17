#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

mkdir -p \
    bootstrap/cache \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs

echo "Installing production Composer dependencies..."
composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader

echo "Installing Node dependencies and building assets..."
npm ci
npm run build

echo "Preparing Laravel runtime..."
php artisan storage:link --relative >/dev/null 2>&1 || true
php artisan migrate --force --no-interaction
php artisan db:seed --class=RolesAndPermissionsSeeder --force --no-interaction
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Release completed."
