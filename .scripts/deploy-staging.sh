#!/bin/bash
set -e

echo "Deployment started ..."

# Enter maintenance mode or return true
# if already is in maintenance mode
(php artisan down) || true

# reset local changes (if any)
echo "git reset --hard"
git reset --hard

echo "git clean -d -f ."
git clean -d -f .

# Pull the latest version of the app
git pull origin main

# Install the dependency versions tested with this release
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

# Clear old component registrations before rebuilding routes
php artisan clear-compiled
php artisan filament:clear-cached-components

# Compile npm assets
npm ci
npm run build

# Run database migrations
php artisan migrate --force

# Cache routes, views, settings, Filament components and icons
php artisan optimize

# Exit maintenance mode
php artisan up

echo "Deployment finished!"
