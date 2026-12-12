#!/usr/bin/env bash
# Full project verification: used by the agent's Stop hook, by CI, and by you.
# Must exit non-zero if anything fails. Fill in the commands for your stack.
set -euo pipefail
cd "$(dirname "$0")/.."

# --- Uncomment / adapt for your stack -----------------------------------

# Node / TypeScript
# npm run typecheck
# npm run lint
# npm test --silent

# Python
# ruff check .
# mypy .
# pytest -q

# Go
# go vet ./...
# go test ./...

# ------------------------------------------------------------------------

echo "⚠️  scripts/check.sh is not configured yet: nothing has been verified." >&2
exit 0  # Delete this line and the one above once you've configured the commands.
