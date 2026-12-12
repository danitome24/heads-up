#!/usr/bin/env bash
# Dev entrypoint. With BOOTSTRAP=1 (the `app` service) it prepares a fresh checkout:
# .env, app key, dependencies, migrations and the asset build. Other services skip it.
set -euo pipefail
cd /app

if [ "${BOOTSTRAP:-0}" = "1" ]; then
  [ -f .env ] || cp .env.example .env

  # Install dependencies when missing or when the lock file changed since the last install.
  if [ ! -f vendor/autoload.php ] || ! cmp -s composer.lock vendor/.composer.lock; then
    composer install --no-interaction --prefer-dist
    cp composer.lock vendor/.composer.lock
  fi
  if [ ! -d node_modules ] || ! cmp -s package-lock.json node_modules/.package-lock.copy.json; then
    npm ci --no-audit --no-fund
    cp package-lock.json node_modules/.package-lock.copy.json
  fi

  grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force

  until pg_isready -h "${DB_HOST:-postgres}" -p "${DB_PORT:-5432}" -q; do
    echo "Waiting for PostgreSQL..."; sleep 1
  done
  php artisan migrate --force

  npm run build
fi

exec "$@"
