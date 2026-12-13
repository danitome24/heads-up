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
A conventional Laravel layout, with a few places added for domain code:

| Layer | Where | What goes there |
|---|---|---|
| HTTP | `app/Http/Controllers`, `app/Http/Requests` | Thin controllers. Form Requests validate input and authorize through policies. Controllers return Inertia responses or redirects. |
| Policies | `app/Policies` | Whether a user may perform an action on a model. |
| Actions | `app/Actions/<Module>/<Verb><Noun>` | One class per write use case with more than one step. A single-statement write may stay in the controller. |
| Queries | `app/Queries` | Reads that are reused or not trivial. Simple reads stay in the controller. |
| Events | `app/Events/<Module>/<Noun><PastTense>` | One class per [event](glossary.md) (e.g. `IncidentPublished`, `MaintenanceStarted`). It carries the changed model and `occurredAt` (`MaintenanceUpdated` also lists the changed attributes), and implements `ShouldDispatchAfterCommit`. Only the Action that makes the change dispatches it. Listeners (notifications) react to it; the request never waits for them. See [ADR 0004](decisions/0004-domain-events.md). |
| Listeners | `app/Listeners` | Queued reactions to events. `NotifyEventAudience` handles every incident and maintenance event on the `database` queue: it calculates the audience (`EventAudience`) and queues one notification per user. |
| Notifications | `app/Notifications/<Module>/<Event>Notification` | The email sent to one user about one event (queued, one job per user). See [notifications](specs/notifications.md). |
| Models | `app/Models` | Eloquent models and their relations. No knowledge of HTTP. |
| Rules | `app/Rules` | Custom validation rules. |
| Console | `app/Console/Commands`, `routes/console.php` | Scheduled commands, run by the `scheduler` service (e.g. starting due maintenances every minute). They call Actions. |

Allowed dependencies:
- HTTP → Actions, Queries, Policies, Models, Rules.
- Actions → Events: each change to an incident or a maintenance dispatches its event from the
  Action, inside the same transaction, so it only fires if the change is committed.
- Events → Listeners (always queued, never run in the request) → Queries, Notifications.
- Console → Actions, Queries.
- Actions and Queries → Models. They never receive the request: they take models and plain
  validated data.
- Models depend on nothing above them.
- The frontend (`resources/js`) talks to the backend only through Inertia props and the
  Wayfinder-generated actions and routes.

When a rule here is broken more than once, turn it into an architecture test.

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
- Each change to an incident or a maintenance is a Laravel event, dispatched by its Action after
  commit and not stored; notifications listen to them: [ADR 0004](decisions/0004-domain-events.md).
- `compose.yaml` is the **development** environment (bind-mounted code). A self-contained
  production image is tracked in [#6](https://github.com/danitome24/heads-up/issues/6).
