# Now, systems and reporting

## Purpose
Answer, for logged-in users and in one screen, "what is happening right now, what is coming
up, and how is every system?", and make publishing an incident or a maintenance one obvious
action. The app is built around events: the **Now** page is where a user lands after logging
in, and **Report** is always one click away.

## Behavior
- Guests never see systems, statuses, incidents or maintenances. The home page (`/`) only
  explains what heads-up does, with "Log in" and "Register". A logged-in user who opens `/`
  goes to Now.
- A top bar is always visible: Now, Systems, a **Report** button and the user's menu.
- **Now** (`/dashboard`) shows, in this order:
  - a one-line summary ("All quiet", or how many open incidents and maintenances in progress);
  - **Happening now**: every `open` incident, newest first, with its system, how long it has
    been open and its latest update; and every `in_progress` maintenance with its estimated
    end. Members of the incident's system get "Add update or resolve"; others "Follow it".
    With nothing happening, it says so and points to reporting an incident;
  - **Coming up**: every `scheduled` maintenance, soonest first, with its day and time window;
  - **Systems**: every system with its status, affected systems first.
  A switch shows "Everything" or only "Your systems" (those the user is a
  [member](members.md) of or [subscribed](subscriptions.md) to). The choice is kept in the URL.
- **Report** (`/report`) publishes in three steps: what it is (incident or maintenance), on
  which system (only the systems the user is a member of), and its details. A system that
  already has an open incident points to it instead. A user who is a member of no system is
  told only members can report, with "Create a system" and "Browse systems". A system's page
  links to Report with that system already chosen.
- A system's page shows its status and how the user relates to it, with tabs: **Activity**
  (happening now, coming up and a history timeline of resolved incidents and completed or
  cancelled maintenances), **Subscriptions**, **Team** and, for members, **Settings**.

## Business rules
- A system's status is derived from what is going on in it, never stored:

  | Status | When |
  |---|---|
  | `Incident` | it has an `open` incident |
  | `Under maintenance` | it has an `in_progress` maintenance and no open incident |
  | `Operational` | otherwise |

  An open incident wins over an in-progress maintenance: an unplanned problem is the more
  urgent news. A `scheduled` maintenance does not change the status.
- Now never shows a system's members or their emails: those are on the system's page.
- Report never shows the audience of the event (see [who needs to know](who-needs-to-know.md)):
  it only says who is emailed in general terms.

## Edge cases and errors
- No systems yet: Now says so and invites the user to create one.
- A maintenance still `in_progress` after its estimated end stays under "Happening now" until
  a member completes it.

## Out of scope
- A public status page: everything here requires being logged in.
- Uptime percentages and a history of past days.
- A calendar view of maintenances.
- Severity levels (degraded vs outage): the spec has none.
