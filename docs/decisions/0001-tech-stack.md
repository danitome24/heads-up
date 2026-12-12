# 0001 — Tech stack: Laravel + Inertia/React, PostgreSQL, Docker Compose

**Date:** 2026-12-12 · **Status:** accepted

## Context
heads-up publishes incidents and maintenances on a system and notifies everyone subscribed
to it and to everything that depends on it. That means, from day one:

- background work (fanning out notifications must not block the request that publishes);
- sending email;
- relational data with a dependency graph between systems;
- a web UI to publish and subscribe.

It is also a public demo: anyone should be able to install and run it on their own machine
with a single, familiar command, without installing a language runtime.

## Decision
- **Backend:** Laravel (latest stable release), using its built-in queues, mail, scheduler,
  Eloquent ORM and migrations.
- **Frontend:** Inertia + React + TypeScript, built with Vite.
- **Persistence:** PostgreSQL.
- **Queues:** Laravel's `database` queue driver, backed by the same PostgreSQL. Moving to
  Redis later is a configuration change (`QUEUE_CONNECTION`), not a code change.
- **Email:** plain SMTP. Locally, Mailpit captures every message and shows it in a web UI.
- **Environment:** our own `compose.yaml` with `app`, `worker`, `postgres` and `mailpit`
  services. `docker compose up -d` installs and runs everything; no local PHP is required.
- **Quality tooling:** Pest (tests), Pint (PHP style), Larastan (PHP static analysis),
  `tsc` (TypeScript typecheck), and Vite+ (`vp check`: Oxlint + Oxfmt) for frontend lint and
  formatting. All of them run from `scripts/check.sh`.

  *Amended 2026-12-12 (#4):* originally ESLint and Prettier; the current Laravel React starter
  kit ships Vite+ instead, so we use it rather than replacing it.

## Alternatives considered
- **TypeScript / Node (e.g. Next.js or Hono):** ruled out because queues, workers, mail and
  the ORM would have to be assembled from separate libraries (BullMQ + Redis, Nodemailer, an
  ORM...). Laravel ships all of them integrated and documented.
- **Livewire or plain Blade for the UI:** fewer moving parts, but we prefer React for the
  interface. Inertia keeps it a single app with server-side routing.
- **Redis as the queue backend:** more realistic at scale and enables Horizon, but it adds a
  service the demo does not need. Reconsider if queue throughput becomes a problem.
- **SQLite:** zero infrastructure, but less realistic. The dependency graph will rely on
  PostgreSQL features (e.g. recursive queries), and tests should run against the same engine.
- **Laravel Sail:** official and convenient, but aimed at development and tied to the `sail`
  script. Our own compose file works the same on any machine and in CI.
- **A real email provider (Resend, SES...):** needs API keys and an external account just to
  try the demo. SMTP + Mailpit shows that emails are sent with no external dependency, and a
  real SMTP server can be configured through `.env`.

## Consequences
- Development and verification run inside Docker, because PHP is not assumed on the host.
  `scripts/check.sh` and CI have to invoke the tooling through containers.
- Two ecosystems to maintain: Composer (PHP) and npm (frontend).
- The `database` queue is the simplest option, but it puts load on PostgreSQL. Watch it if
  notification fan-out grows large.
- A `worker` process must always be running in addition to the web app, or notifications
  will not be sent.
