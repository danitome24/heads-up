# 0004 — Each change to an incident or a maintenance is a Laravel event, dispatched after commit

**Date:** 2026-12-13 · **Status:** accepted

## Context
Every change to an incident or a maintenance is an [event](../glossary.md) whose audience is
notified ([incidents and maintenances](../specs/incidents-and-maintenances.md),
[notifications](../specs/notifications.md)). Incidents (#13) and maintenances (#14) were built
in parallel, before notifications (#16), so they needed one shared way to make each change
identifiable without sending anything yet. Notifications add two constraints: the request that
causes an event must not wait for or fail because of the emails, and no email may go out for a
change that was rolled back.

## Decision
- **One Laravel event class per spec event**, in `app/Events/<Module>/<Noun><PastTense>`:
  - incidents: `IncidentPublished`, `IncidentUpdateAdded`, `IncidentResolved`;
  - maintenances: `MaintenancePublished`, `MaintenanceUpdated`, `MaintenanceStarted`,
    `MaintenanceCompleted`, `MaintenanceCancelled`.
- **Payload:** the changed model (`IncidentUpdateAdded` carries the `IncidentUpdate`) and
  `occurredAt`, the moment of the change. `MaintenanceUpdated` also lists the changed
  attributes. No author: no spec event needs one yet.
- **Dispatched only by the Action that makes the change**, never by controllers, models or
  observers. A scheduled change (a maintenance starting) goes through an Action too, called
  from a console command.
- **After commit:** every event implements `ShouldDispatchAfterCommit`. Actions that change
  state lock the row, re-check the status and dispatch inside the transaction, so the event
  fires once and only if the change is committed. A save that changes nothing raises no event.
- **Not stored.** No `events` table: the event lives in memory until its listeners run.
  Notifications (#16) add queued listeners; the audience is calculated there, per event
  ([ADR 0002](0002-subscriptions-and-audience.md)).

## Alternatives considered
- **An `events` table (outbox) written in the same transaction:** gives durable delivery and a
  history, but nothing reads it yet. The `database` queue (`jobs` table) is enough for this
  demo: the only gap is a crash between the commit and queueing the listener. If that ever
  matters, an outbox can be added behind these same event classes.
- **Eloquent model events or observers (`updated`, `created`):** ruled out because they fire
  on every save, including the ones that are not spec events (an incident update's parent
  touched, a no-op save), and they cannot tell "started by the scheduler" from "edited".
- **One generic event with a `type` field:** ruled out because listeners would switch on a
  string and the payload could not be typed per event.
- **Sending notifications directly from the Actions:** ruled out because the request would
  wait for the audience query and the queue, and #13/#14 had to ship before #16.

## Consequences
- #16 only adds listeners (queued, one per event class or one for all); no Action changes.
- Tests assert events with `Event::fake([...])` on the specific classes. Faking every event
  also fakes framework events, so tests should list the classes they check.
- An event dispatched outside a transaction fires immediately; Actions with more than one write
  must keep a transaction around them.
- If emails ever need to name who made the change, the author has to be added to every event
  class at once.
- A listener that fails after commit does not undo the change. Retries and "one email per user
  per event" are the listener's job (see [notifications](../specs/notifications.md)).
