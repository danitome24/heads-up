#!/usr/bin/env bash
# Runs once, when the postgres volume is first created: separate database for the test suite.
set -euo pipefail
psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" \
  -c "CREATE DATABASE heads_up_test OWNER \"$POSTGRES_USER\";"
