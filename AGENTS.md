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
- `scripts/check.sh` — full verification (tests + typecheck + lint). Not configured yet.
- `.claude/` — Leash hooks, commands and reviewer agent
- `.github/workflows/check.yml` — CI, runs `scripts/check.sh`

## Commands
- Full verification: `bash scripts/check.sh`
- Install, single tests, run locally: pending until the skeleton and Docker setup exist.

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
- ...
