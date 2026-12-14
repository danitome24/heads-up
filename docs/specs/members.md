# Members

## Purpose
Decide who can act on a system. The members of a system are its team: they publish and
handle its incidents and maintenances and manage the system. Being a member is separate from
being a subscriber. A subscription only means "I want to know". Members are always
notified, as if they were subscribed.

## Behavior
- The user who creates a system becomes its first member.
- A member can add any registered user as a member of the system, by that user's email, and
  remove a member.
- While a member types the start of an email (at least 2 characters), the app suggests up to 5
  registered users whose email starts with it and who are not members yet. Emails are compared
  case-insensitively.
- A member can leave the system.
- A system's page lists its members.
- A user can see the systems they are a member of, with each one's status, on
  [Now](dashboard.md) ("Your systems") and in the systems list. The systems list shows them first, marked "Member". A user who is a
  member of no system sees what a member is and how to create or browse systems.

## Business rules
- Only members of a system can:
  - publish and change its incidents and maintenances (see
    [incidents and maintenances](incidents-and-maintenances.md));
  - edit or remove the system (see [systems](systems.md));
  - manage the systems their system is subscribed to (see [subscriptions](subscriptions.md));
  - add and remove its members.
- A system always has at least one member. The last member cannot leave or be removed.
- A user is a member of a given system at most once. Adding an existing member changes
  nothing.
- Members of a system are always in the audience of its events and, like user subscribers,
  in the audience of the events of the systems it is directly subscribed to (see
  [who needs to know](who-needs-to-know.md)).
- A user is either a member or a user subscriber of a given system, never both: being a member
  already includes hearing about it.
  - Adding a user subscriber as a member removes their subscription to that system.
  - A member who leaves or is removed is not subscribed automatically. To keep hearing about
    the system, they subscribe like anyone else.

## Edge cases and errors
- A non-member trying to act on a system: refused (forbidden).
- The last member trying to leave, or being removed: refused, with a message to add another
  member or remove the system.
- A user who is the only member of a system cannot delete their account until they add
  another member or remove the system.
- Adding a user who does not exist: refused (validation error).

## Out of scope
- Roles inside a system (owner vs member) and global admins.
- Invitations by email or accepting an invitation: members are added directly.
- Members who are not registered users.
