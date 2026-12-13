# Subscriptions

## Purpose
A subscription says "this subscriber wants to know what happens to that system". The
subscriber is either a user or another system. A system subscriber is how impact spreads one
hop: "Checkout is subscribed to API" means that a problem on API affects Checkout, so
Checkout's members and user subscribers must hear about it too (see
[who needs to know](who-needs-to-know.md)). A subscription grants no permissions: acting on a
system is for its [members](members.md).

## Behavior
- A logged-in user can subscribe themselves to any system and unsubscribe from it.
- A logged-in user can see the systems they are subscribed to on their dashboard
  ("Subscribed systems"), with each one's status. The systems list marks them "Subscribed".
- The dashboard also lists the open incidents and the upcoming (`scheduled` or `in_progress`)
  maintenances on the systems the user is a member of or subscribed to.
- A member of a system can subscribe that system to another system, and remove that
  subscription.
- A system's page shows the systems it is subscribed to and the systems subscribed to it.

## Business rules
- A user manages only their own subscriptions. A user cannot subscribe or unsubscribe another
  user.
- Only members of the subscribing system manage its system subscriptions. "Checkout is
  subscribed to API" is decided by Checkout's members, not API's.
- A user cannot subscribe to a system they are a [member](members.md) of: members already
  hear about it.
- Subscribing is idempotent: a subscriber is subscribed to a given system at most once.
  Subscribing again changes nothing, and so does unsubscribing when not subscribed.
- A system cannot subscribe to itself.
- Two systems can be subscribed to each other (A to B and B to A). Each one's people then
  hear about the other's events.
- A subscription made or removed while an incident or a maintenance is ongoing counts from the
  next event on, because the audience is calculated when each event is notified.

## Edge cases and errors
- Subscribing a system to itself: refused with a validation error.
- A member subscribing to their own system: refused, with a message that members are already
  notified.
- A non-member trying to manage a system's subscriptions: refused (forbidden).
- Subscribing to a system that no longer exists: refused (not found).
- Removing a system removes all of its subscriptions, both ways (see [systems](systems.md)).
- Removing a user removes their subscriptions.

## Out of scope
- Anonymous or email-only subscribers, double opt-in, unsubscribe links with tokens.
- Subscribing to a single incident or maintenance instead of a system.
- Choosing which events a subscription notifies about (filters, digests).
