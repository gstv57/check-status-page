#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

composer_stamp="vendor/.composer.lock.sha1"
package_stamp="node_modules/.package-lock.sha1"

mkdir -p \
    bootstrap/cache \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/testing \
    storage/framework/views \
    storage/logs

composer_hash="$(sha1sum composer.lock | awk '{print $1}')"

if [ ! -f vendor/autoload.php ] || [ ! -f "$composer_stamp" ] || [ "$(cat "$composer_stamp" 2>/dev/null || true)" != "$composer_hash" ]; then
    echo "Installing Composer dependencies..."
    composer install --no-interaction --prefer-dist --optimize-autoloader
    printf '%s' "$composer_hash" > "$composer_stamp"
else
    echo "Composer dependencies are up to date."
fi

if [ -f package-lock.json ]; then
    package_hash="$(sha1sum package-lock.json | awk '{print $1}')"
else
    package_hash="$(sha1sum package.json | awk '{print $1}')"
fi

if [ ! -d node_modules ] || [ ! -f "$package_stamp" ] || [ "$(cat "$package_stamp" 2>/dev/null || true)" != "$package_hash" ]; then
    echo "Installing Node dependencies..."
    npm ci
    printf '%s' "$package_hash" > "$package_stamp"
else
    echo "Node dependencies are up to date."
fi

echo "Project dependencies are ready."

