#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

mkdir -p \
    bootstrap/cache \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs

if [ -f artisan ] && [ -f vendor/autoload.php ] && [ ! -L public/storage ] && [ ! -e public/storage ]; then
    php artisan storage:link --relative >/dev/null 2>&1 || true
fi

exec "$@"

