#!/usr/bin/env bash
# Formats a single file. Used by the PostToolUse hook after every agent edit.
# Usage: scripts/format.sh <file-path>
# Must never break the flow: if there's no formatter for that file type, or the dev
# stack isn't running, it does nothing.
set -uo pipefail
file="${1:-}"
[ -z "$file" ] || [ ! -f "$file" ] && exit 0

root="$(cd "$(dirname "$0")/.." && pwd)"
cd "$root"

# Path relative to the repo root (the container mounts the repo at /app).
abs="$(cd "$(dirname "$file")" && pwd)/$(basename "$file")"
case "$abs" in
  "$root"/*) rel="${abs#"$root"/}" ;;
  *) exit 0 ;;
esac

docker compose ps --status running --services 2>/dev/null | grep -qx app || exit 0

case "$rel" in
  vendor/*|node_modules/*|public/build/*) : ;;
  *.php) docker compose exec -T app vendor/bin/pint "$rel" ;;
  resources/*.ts|resources/*.tsx|resources/*.js|resources/*.jsx|resources/*.css|resources/*.json)
    docker compose exec -T app npx vp fmt "$rel" ;;
  *) : ;;
esac
exit 0
