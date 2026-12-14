# Incidents and maintenances

## Purpose
Tell people what is happening to a system. An **incident** is an unplanned problem
("Database is down"). A **maintenance** is planned work announced in advance ("database
upgrade on 20/12, from 02:00 to an estimated 06:00"). Both carry the same weight: each change
in them is an event that its [audience](who-needs-to-know.md) is
[notified](notifications.md) about.

## Behavior

### Incidents
- A [member](members.md) of a system can publish an incident on it, with a title and a
  description, from [Report](dashboard.md).
  It starts as `open`.
- While it is open, a member can add an **incident update**: a timestamped message
  reporting progress. Updates are listed in order.
- A member can resolve an open incident, with an optional closing message. It moves
  to `resolved`.

```
open ──► resolved
```

### Maintenances
- A member of a system can publish a maintenance on it, with a title, a description, a
  **scheduled start** and an **estimated end**, from [Report](dashboard.md). It starts as
  `scheduled`.
- While it is `scheduled`, the title, description, scheduled start and estimated end can be
  updated, and it can be cancelled (`cancelled`).
- At the scheduled start it moves to `in_progress` on its own (through the scheduler).
- While it is `in_progress`, the description and estimated end can be updated.
- A member marks it `completed` by hand, whenever the work actually finishes, before or after
  the estimated end.

```
scheduled ──► in_progress ──► completed
    │
    └──► cancelled
```

## Business rules
- Only members of the system can publish, update, resolve, complete or cancel its incidents
  and maintenances. Anyone logged in can read them; guests cannot. A system's
  [status](dashboard.md) is derived from its open incident and in-progress maintenances.
- An incident or a maintenance affects exactly **one** system. Its impact reaches the systems
  directly subscribed to it, not a list of affected systems.
- A system has at most one `open` incident at a time, so there is a single place to follow it.
- The estimated end is later than the scheduled start.
- When publishing or rescheduling, the scheduled start is in the future.
- `resolved` incidents and `completed` or `cancelled` maintenances are history: read-only.
- Every change listed below is an event, and its audience is notified:

  | Incident | Maintenance |
  |---|---|
  | published | published |
  | update added | updated (title, description, start or end) |
  | resolved | started (`in_progress`) |
  |  | completed |
  |  | cancelled |

## Edge cases and errors
- Publishing an incident on a system that already has an open incident: refused. Add an update
  to the existing one instead.
- A maintenance whose scheduled start passes while the scheduler is down starts as soon as the
  scheduler runs again. It is still notified.
- A maintenance still `in_progress` after its estimated end stays `in_progress`. Nothing
  happens automatically. The users can update the estimated end.
- Maintenances can overlap on the same system, and with an open incident.
- Updating or resolving an incident or maintenance that is already history: refused.

## Out of scope
- Severity or impact levels.
- More incident states (investigating, identified, monitoring).
- Several affected systems per incident or maintenance.
- Recurring maintenances.
- Reopening a resolved incident: publish a new one instead.
