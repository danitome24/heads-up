#!/usr/bin/env bash
# "PostToolUse" hook: after every agent edit, format the touched file.
# Never blocks: if anything fails, the agent carries on (real linting happens in check.sh).
set -uo pipefail
input="$(cat)"
cd "${CLAUDE_PROJECT_DIR:-.}"

file="$(printf '%s' "$input" | sed -n 's/.*"file_path"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p' | head -n 1)"
[ -n "$file" ] && bash scripts/format.sh "$file" >/dev/null 2>&1
exit 0
