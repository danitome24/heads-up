# AGENTS.md

<!--
This file is an INDEX, not an encyclopedia. Target: < 100 lines.
- If something needs more than 2-3 lines, it goes in docs/ and is only linked here.
- If something can be checked by a machine (formatting, lint, imports...), it goes in a
  hook/linter/CI, not here.
-->

## What this project is
heads-up answers "who needs to know?": publish an incident or maintenance on a system and
notify everyone subscribed to it and to everything that depends on it. A public demo built
with [Leash](https://github.com/danitome24/leash).
Stack: Laravel + Inertia/React/TypeScript, PostgreSQL, Docker Compose (see
[ADR 0001](docs/decisions/0001-tech-stack.md)).

## Repo map
- `docs/` — project documentation (source of truth)
- `app/`, `routes/`, `database/`, `resources/js/` — the Laravel app (React starter kit)
- `tests/` — Pest tests (`Feature/`, `Unit/`, `Fixtures/`)
- `compose.yaml`, `Dockerfile`, `docker/` — development environment (code bind-mounted)
- `scripts/check.sh` — full verification (Pint, Larastan, Vite+ check, tsc, Pest), via Docker
- `scripts/format.sh` — formats one file (Pint / Oxfmt) inside the running `app` container
- `.claude/` — Leash hooks, commands and reviewer agent
- `.github/workflows/check.yml` — CI, runs `scripts/check.sh`

## Commands
Everything runs in Docker; no local PHP or Node is needed.
- Install and run: `docker compose up -d` (first run installs dependencies, migrates and
  builds assets). App: http://localhost:8000 · Mailpit: http://localhost:8025
- Host ports: `APP_PORT` (default 8000) and `MAILPIT_PORT` (default 8025) env vars
- Stop: `docker compose down` (add `-v` to also drop the database)
- Full verification: `bash scripts/check.sh`
- Single test: `docker compose exec app php artisan test --filter=<name>`
- Artisan / Composer / npm: `docker compose exec app php artisan <cmd>` (same for `composer`, `npm`)
- Rebuild assets after frontend changes: `docker compose exec app npm run build`

## Documentation (read what's relevant BEFORE planning)
- `docs/glossary.md` — domain terminology. Use these exact terms.
- `docs/architecture.md` — layers, allowed dependencies, key decisions.
- `docs/specs/` — functional specifications per module.
- `docs/decisions/` — design decisions (ADRs). Check before changing anything structural.
<!-- add each new doc here with one line on when to read it -->

## How we work
1. One GitHub issue = one session = one PR. Read the issue first (`gh issue view <n>`).
   Branch: `<n>-<short-slug>` (e.g. `42-login-oauth`).
2. Sessions start in plan mode: explore the code and the relevant docs, then propose a plan
   with a risk level (low / medium / high). Don't edit until the plan is approved.
3. If the plan doesn't fit in one session, don't start: propose how to split the issue.
4. Implement in small steps, verifying each one.
5. If a decision contradicts docs/ or isn't covered by them, stop and ask.
6. Finish with `/pr`.

## Definition of Done
A task is NOT done until:
- [ ] New or updated tests cover the change
- [ ] `bash scripts/check.sh` passes (paste a summary of the output)
- [ ] If behavior changes, the corresponding doc in docs/ is updated
- [ ] Final summary: what was done, what was ruled out and why, what's left

## Rules that can't be checked automatically
<!-- Only judgment/intent. If a rule can be automated, move it to a hook/linter. -->
- Don't modify existing tests to make them pass; if a test looks wrong, say so and ask.
- Don't add new dependencies without mentioning them in the plan.

## Lessons learned
<!-- Repeated agent mistakes. One line each. Review periodically:
     if something here can be automated, move it to a hook/linter and delete it. -->
- The Packagist `laravel/react-starter-kit` package is stale; scaffold with `laravel new --react`
  (the installer pulls the current kit).
- Postgres timestamps here have second precision: tests that compare stored dates with `now()`
  use `freezeSecond()`, not `freezeTime()` (which keeps microseconds).
