# Systems

## Purpose
A system is what incidents and maintenances are published on, what users and other systems
subscribe to, and what a team of members is responsible for. This module covers creating,
editing and removing systems.

## Behavior
- Any logged-in user can create a system with a name and an optional description. They become
  its first [member](members.md).
- Every system's status is shown on [Now](dashboard.md). Guests see no systems.
- Any logged-in user can list systems and see one. The systems list is a single catalogue:
  the systems the user is a member of come first, marked "Member", then the rest, sorted by
  name. Each row shows the system's status and member count, and is marked "Subscribed" if the
  user is subscribed to it. The list can be searched by name and narrowed to the user's own
  systems.
- A system's page shows its status and how the user relates to it (member, subscribed or not
  notified), with tabs for its activity (open incident, maintenances and history), its
  subscriptions (its user subscribers, the systems subscribed to it and the systems it is
  subscribed to), its team and, for members, its settings (edit and remove). See
  [Now and reporting](dashboard.md).
- A member can edit the system's name and description.
- A member can remove the system. Removal is never a single click: the member must
  **confirm it explicitly** by typing the system's name exactly before anything is removed.
- Removing a system also removes its memberships, every subscription to it (from users and
  from systems) and every subscription it has to other systems. Nobody is notified.

## Business rules
- Only members can edit or remove a system.
- System names are unique, case-insensitive, and required.
- A system cannot be removed while it has an `open` incident or a `scheduled` or
  `in_progress` maintenance. These must be resolved, completed or cancelled first, so an
  ongoing event is never lost.
- Removing a system with resolved incidents or completed or cancelled maintenances also
  removes that history.

## Edge cases and errors
- Creating or renaming to a name that already exists: refused with a validation error.
- A non-member trying to edit or remove a system: refused (forbidden).
- Removing without typing the system's exact name: refused with a validation error, nothing
  is removed.
- Removing a system with an active event: refused, with a message naming the event.
- Removing a system that other systems are subscribed to: allowed. The people of those
  systems stop hearing about this system's events. The confirmation warns about it,
  naming the subscribed systems.

## Out of scope
- Archiving or restoring removed systems.
- Grouping systems (teams, tags, environments).
