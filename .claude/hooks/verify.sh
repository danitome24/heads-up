#!/usr/bin/env bash
# "Stop" hook: when the agent thinks it's done, run scripts/check.sh.
# If it fails, exit with code 2 → the agent can NOT stop and receives the error to fix it.
# After MAX_ATTEMPTS failed attempts it lets the agent stop (to avoid looping) and warns.
set -uo pipefail
MAX_ATTEMPTS=3

input="$(cat)"
cd "${CLAUDE_PROJECT_DIR:-.}"

# No changes in the working tree → nothing to verify (e.g. it only answered a question).
if git rev-parse --is-inside-work-tree >/dev/null 2>&1; then
  if git diff --quiet && git diff --cached --quiet \
     && [ -z "$(git ls-files --others --exclude-standard)" ]; then
    exit 0
  fi
fi

session_id="$(printf '%s' "$input" | sed -n 's/.*"session_id"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p')"
counter="${TMPDIR:-/tmp}/claude-verify-${session_id:-default}"
attempts="$(cat "$counter" 2>/dev/null || echo 0)"

if output="$(bash scripts/check.sh 2>&1)"; then
  rm -f "$counter"
  exit 0
fi

attempts=$((attempts + 1))
echo "$attempts" > "$counter"

if [ "$attempts" -ge "$MAX_ATTEMPTS" ]; then
  rm -f "$counter"
  echo "⚠️  scripts/check.sh still failing after $MAX_ATTEMPTS attempts. Allowing stop: review manually."
  exit 0
fi

{
  echo "Verification (scripts/check.sh) failed. The task is not done."
  echo "Fix the errors without modifying tests to make them pass. Attempt $attempts/$MAX_ATTEMPTS."
  echo "--- last lines of output ---"
  printf '%s\n' "$output" | tail -n 60
} >&2
exit 2
