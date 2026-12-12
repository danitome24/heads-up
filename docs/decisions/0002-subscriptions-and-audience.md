# 0002 — Subscriptions for users and systems; one-hop audience calculated per event

**Date:** 2026-12-12 · **Status:** accepted

## Context
heads-up has to answer "who needs to know?" when an incident or a maintenance is published on
a system: the people of that system, and the people of the systems it affects. A person
interested in a system and a system affected by another express the same thing: "this
subscriber wants to know what happens to that system".

## Decision
- One relation, **subscription**, for users and systems alike. There is no separate dependency
  concept.
- The **audience** is one hop, calculated per event and never stored. The rules are in
  [who needs to know](../specs/who-needs-to-know.md). Members come from
  [ADR 0003](0003-system-members.md).
- **Storage:** one `subscriptions` table with `system_id` (the system subscribed to) and two
  nullable foreign keys, `subscriber_user_id` and `subscriber_system_id`. PostgreSQL enforces
  the rules:
  - `CHECK (num_nonnulls(subscriber_user_id, subscriber_system_id) = 1)`: exactly one
    subscriber;
  - `CHECK (subscriber_system_id IS DISTINCT FROM system_id)`: no self-subscription;
  - partial unique indexes on `(system_id, subscriber_user_id)` and
    `(system_id, subscriber_system_id)`: no duplicates;
  - every foreign key is `ON DELETE CASCADE`, so removing a system or a user removes its
    subscriptions both ways.

  In Eloquent these are plain `belongsToMany` relations over that table (user subscribers,
  system subscribers, systems subscribed to). The audience is one query: S plus the
  `subscriber_system_id` values of the rows on S, then the distinct users who are members or
  user subscribers of any of those systems.

Behavior: [subscriptions](../specs/subscriptions.md).

## Alternatives considered
- **Two relations (user subscriptions + system dependencies):** ruled out because they would
  be two names, two models and two UIs for the same idea.
- **Transitive audience (follow the chain of system subscribers):** ruled out because every
  notification would end up reaching almost everyone. If a system's people need to know about
  another system further away, that system subscribes to it directly.
- **Laravel polymorphic relation (`subscriber_type` + `subscriber_id`):** ruled out because
  `subscriber_id` cannot have a real foreign key. Integrity and cascading would live only in
  PHP.
- **Two tables (`user_subscriptions`, `system_subscriptions`):** the simplest SQL, but it
  brings back in storage the two relations this decision removes from the domain.
- **Storing the audience when an incident or maintenance is published:** ruled out because the
  audience must reflect the members and subscriptions at each event. A stored audience would
  also have to be kept in sync.

## Consequences
- The subscription rules hold even if the application has a bug, because the database enforces
  them. The price: Eloquent has no ready-made relation for "a subscriber of either kind", so a
  subscription needs a small accessor to tell which kind it is.
- The audience query is a single join, with no recursion. Mutual subscriptions (A to B and B to
  A) need no special handling. It must keep `DISTINCT` (one email per user).
- The UI must handle both kinds of subscriber.
