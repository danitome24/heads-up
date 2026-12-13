# Status page

## Purpose
Answer "is everything OK right now?" for anyone, logged in or not, in one screen. The status
page is the app's home (`/`): it lists every [system](systems.md) with its current
**status**, and, for logged-in users, the maintenances coming up.

## Behavior
- Anyone, logged in or not, sees every system, sorted by name, with its name, its
  description and its status.
- An overall banner sums it up: "All systems operational", or how many systems have an
  incident or, if none does, how many are under maintenance.
- A logged-in user also sees the **upcoming maintenances**: those `scheduled` or
  `in_progress` on any system, soonest first and grouped by the day they start, with their
  system, title and time window. Each one links to the maintenance. Systems link to their
  page.
- A guest sees, instead, an invitation to log in to see incidents and maintenances.
- The header shows the app's name and "Log in" / "Register", or "Dashboard" when logged in.

## Business rules
- A system's status is derived from what is going on in it, never stored:

  | Status | When |
  |---|---|
  | `Incident` | it has an `open` incident |
  | `Under maintenance` | it has an `in_progress` maintenance and no open incident |
  | `Operational` | otherwise |

  An open incident wins over an in-progress maintenance: an unplanned problem is the more
  urgent news. A `scheduled` maintenance does not change the status.
- Guests see only each system's name, description and status: never its members, their
  emails, its subscriptions, or the title or content of its incidents and maintenances.
  Reading incidents and maintenances requires being logged in (see
  [incidents and maintenances](incidents-and-maintenances.md)).

## Edge cases and errors
- No systems yet: the banner says "All systems operational" and the list says there are none.
- No scheduled or in-progress maintenances: the section says none are scheduled.
- A maintenance still `in_progress` after its estimated end keeps the system under
  maintenance until a member completes it.

## Out of scope
- Uptime percentages and a history of past days.
- A calendar view of maintenances.
- Severity levels (degraded vs outage): the spec has none.
- Subscribing from the status page, or any guest subscription.
