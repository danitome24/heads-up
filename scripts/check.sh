#!/usr/bin/env bash
# Full project verification: used by the agent's Stop hook, by CI, and by you.
# Runs every tool inside the dev `app` container. Exits non-zero if anything fails.
set -euo pipefail
cd "$(dirname "$0")/.."

# Starts the stack if needed (first run installs everything) and waits until it's healthy.
docker compose up -d --wait --wait-timeout 600

run() {
  echo "▶ $*"
  docker compose exec -T app "$@"
}

run vendor/bin/pint --parallel --test                              # PHP style
run vendor/bin/phpstan analyse --no-progress --memory-limit=1G     # Larastan
run npm run --silent check                                         # Vite+: Oxlint + Oxfmt
run npm run --silent types:check                                   # tsc
run npm run --silent build                                         # Vite build (Pest renders pages via the manifest)
run php artisan config:clear --quiet
run php artisan test                                               # Pest, against Postgres

echo "✅ All checks passed."
