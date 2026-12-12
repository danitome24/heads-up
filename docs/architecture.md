# Architecture

## Overview
A single Laravel application serves the web UI (Inertia + React, with assets built by Vite)
and writes to PostgreSQL. Slow work, such as sending notifications, is pushed to a queue
stored in PostgreSQL. A separate `worker` process takes jobs from that queue and sends email
over SMTP; locally, Mailpit captures that email. A `scheduler` process queues time-based
work, such as a maintenance that starts at a given time. Everything runs with Docker
Compose. See [ADR 0001](decisions/0001-tech-stack.md).

```
browser ──► app (Laravel + Inertia/React) ──► PostgreSQL ◄── worker (queue:work) ──► SMTP
                                               (data + jobs)                         (Mailpit locally)
                                                    ▲
                                       scheduler (schedule:work)
```

## Layers and allowed dependencies
<!-- E.g.: domain depends on nothing; application depends on domain; infra depends on both.
     When a rule here is broken more than once, turn it into an architecture test or
     linter rule (dependency-cruiser, import-linter, ArchUnit...). -->

## Key decisions
<!-- One-line summary with a link to the ADR in docs/decisions/ -->
- Laravel + Inertia/React/TypeScript, PostgreSQL, `database` queue, SMTP (Mailpit locally), worker +
  scheduler, run with Docker Compose: [ADR 0001](decisions/0001-tech-stack.md).
- Authentication: the password-based auth that ships with the Laravel React starter kit
  (Fortify: login, registration, password reset, 2FA).
- Subscriptions for users and systems; the audience is one hop (members and user subscribers of
  the system and of the systems directly subscribed to it), calculated per event and never
  stored: [ADR 0002](decisions/0002-subscriptions-and-audience.md).
- Only a system's members can act on it; no other roles: [ADR 0003](decisions/0003-system-members.md).
- `compose.yaml` is the **development** environment (bind-mounted code). A self-contained
  production image is tracked in [#6](https://github.com/danitome24/heads-up/issues/6).
