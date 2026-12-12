#!/usr/bin/env bash
# Formats a single file. Used by the PostToolUse hook after every agent edit.
# Usage: scripts/format.sh <file-path>
# Must never break the flow: if there's no formatter for that file type, it does nothing.
set -uo pipefail
file="${1:-}"
[ -z "$file" ] || [ ! -f "$file" ] && exit 0

case "$file" in
  # Node / TypeScript
  # *.ts|*.tsx|*.js|*.jsx|*.json|*.css|*.md) npx --no-install prettier --write "$file" ;;

  # Python
  # *.py) ruff format "$file" && ruff check --fix "$file" ;;

  # Go
  # *.go) gofmt -w "$file" ;;

  *) : ;;
esac
exit 0
