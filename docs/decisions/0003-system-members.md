# 0003 — System members decide who can act on a system

**Date:** 2026-12-12 · **Status:** accepted

## Context
Incidents and maintenances are announcements that reach other people. Not every logged-in
user should be able to publish, change or close them on any system, nor rename, remove or
re-wire a system they have nothing to do with. Each system has a team that is responsible for
it, and that team must always hear about what happens to it.

## Decision
- **Membership** is a relation of its own, separate from subscriptions. Only a system's
  members can act on it, and they are always in its audience
  ([ADR 0002](0002-subscriptions-and-audience.md)).
- No other roles: all members of a system are equal, and there are no global admins.
- **Storage:** a `system_members` table (`system_id`, `user_id`), unique on the pair, with both
  foreign keys `ON DELETE CASCADE`. Permissions are checked with Laravel policies. The "at least
  one member" rule and "member or subscriber of a system, never both" are enforced by the
  application, because constraints cannot express them across tables.

Behavior: [members](../specs/members.md).

## Alternatives considered
- **Membership as a kind of subscription (a flag or type on `subscriptions`):** ruled out
  because being a member is about permissions and wanting to know is not. Mixing them would let
  a subscription grant rights, and unsubscribing would remove them.
- **Single owner per system:** ruled out because a team must keep working when one person is
  away or leaves.
- **Global admin role:** ruled out because it needs someone to administer the whole app, which
  a demo does not have.
- **Anyone logged in can act on any system:** ruled out because anyone could announce or close
  an incident on a system that is not theirs.

## Consequences
- Every write action on a system, its incidents and maintenances goes through a policy that
  checks membership.
- The audience calculation joins two tables (members and subscriptions) instead of one.
- The "at least one member" rule reaches the existing account deletion: the only member of a
  system cannot delete their account.
