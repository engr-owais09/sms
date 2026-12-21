#!/usr/bin/env bash
# EduCore SaaS — Safe Production Deployment Script
# Never runs migrate:fresh, migrate:reset, or development seeders.
# Usage: APP_DIR=/var/www/educore HEALTH_URL=https://educore.example.com/health bash deploy/scripts/deploy.sh

set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/educore}"
BRANCH="${BRANCH:-main}"
HEALTH_URL="${HEALTH_URL:-http://127.0.0.1/health}"
PHP_BIN="${PHP_BIN:-php}"
PHP_FPM_SERVICE="${PHP_FPM_SERVICE:-php8.3-fpm}"

cd "$APP_DIR"

echo "[1/8] Pulling latest code from origin/${BRANCH}..."
git fetch origin "$BRANCH"
git pull --ff-only origin "$BRANCH"

echo "[2/8] Installing production Composer dependencies..."
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

echo "[3/8] Building frontend Vite assets..."
npm ci
npm run build

echo "[4/8] Running additive migrations on migrator role (pgsql)..."
"$PHP_BIN" artisan migrate --database=pgsql --force

echo "[5/8] Verifying PostgreSQL role separation (educore_app vs educore_migrator)..."
"$PHP_BIN" artisan educore:verify-db-roles

echo "[6/8] Refreshing Laravel caches..."
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache

echo "[7/8] Restarting queue workers and reloading PHP-FPM..."
"$PHP_BIN" artisan queue:restart
if command -v systemctl >/dev/null 2>&1; then
    sudo systemctl reload "$PHP_FPM_SERVICE"
fi

echo "[8/8] Verifying readiness endpoint: ${HEALTH_URL}..."
curl -fsS --max-time 10 "$HEALTH_URL"
echo ""
echo "Deployment completed successfully."
