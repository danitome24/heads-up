# Dashboard and status

## Purpose
Answer, in one screen and only for logged-in users, "is everything OK right now, what affects
me, and what is coming up?". The dashboard is where a user lands after logging in: it shows
the **status** of every [system](systems.md), the systems the user follows, the open
incidents and the upcoming maintenances.

## Behavior
- Guests never see systems, statuses, incidents or maintenances. The home page (`/`) only
  explains what heads-up does, with "Log in" and "Register". A logged-in user who opens `/`
  goes to the dashboard.
- An overall banner sums up every system: "All systems operational", or how many systems have
  an incident (naming them), or, if none does, how many are under maintenance. It links to
  the matching tab.
- The dashboard has four tabs:
  - **All systems**: every system with its status, affected systems first. Each one is marked
    "Member" or "Subscribed" when that applies to the user.
  - **Your systems**: the systems the user is a [member](members.md) of or
    [subscribed](subscriptions.md) to. Empty, it explains what members and subscribers are,
    with "Create a system" and "Browse systems".
  - **Open incidents**: every `open` incident, newest first, with its system.
  - **Maintenances**: every `scheduled` or `in_progress` maintenance, soonest first, grouped
    by the day it starts, with its system and time window.
- The selected tab is kept in the URL and survives reloads.

## Business rules
- A system's status is derived from what is going on in it, never stored:

  | Status | When |
  |---|---|
  | `Incident` | it has an `open` incident |
  | `Under maintenance` | it has an `in_progress` maintenance and no open incident |
  | `Operational` | otherwise |

  An open incident wins over an in-progress maintenance: an unplanned problem is the more
  urgent news. A `scheduled` maintenance does not change the status.
- The dashboard never shows a system's members or their emails: those are on the system's
  page.

## Edge cases and errors
- No systems yet: the banner says "All systems operational" and the list invites the user to
  create the first one.
- A maintenance still `in_progress` after its estimated end keeps the system under
  maintenance until a member completes it.

## Out of scope
- A public status page: everything here requires being logged in.
- Uptime percentages and a history of past days.
- A calendar view of maintenances.
- Severity levels (degraded vs outage): the spec has none.
