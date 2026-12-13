# Notifications

## Purpose
Reach the audience of every event by email, without making the person who publishes wait for
it.

## Behavior
- Every event listed in [incidents and maintenances](incidents-and-maintenances.md) sends a
  notification to each user in its [audience](who-needs-to-know.md):
  - incident: published, update added, resolved;
  - maintenance: published, updated, started, completed, cancelled.
- The request that causes the event (publishing, updating, resolving...) only records it and
  queues the work. The audience is calculated and the emails are sent later, by the worker.
- A maintenance start is triggered by the scheduler at the scheduled start and goes through
  the same queue.
- Each email says:
  - the system of the incident or maintenance and why the user is told: member or subscriber
    of that system, or of a system subscribed to it (naming that system). A user in the
    audience for several reasons is given the most direct one, in this order: member of the
    system, subscriber of the system, member of a system subscribed to it, subscriber of a
    system subscribed to it (the first of those systems by name);
  - what happened (the event) and when;
  - the title, the latest message or description, and for maintenances the scheduled start
    and estimated end;
  - a link to the incident or maintenance in heads-up.

## Business rules
- **Exactly one email per user per event**, even when the user is in the audience for several
  reasons (e.g. a subscriber of the system and of a system subscribed to it).
- Sending never blocks or fails the request that caused the event.
- A failed send is retried. A user's failure does not stop the emails to the rest of the
  audience, and a retry must not send a second email to users who already got it.
- Emails go out in the order the events happened for a given incident or maintenance, as far
  as the queue allows. Each email is self-contained, so a late one still makes sense.

## Edge cases and errors
- Empty audience: nothing is sent.
- A user removed after the event was queued: skipped.
- An incident or maintenance removed (with its system) before its emails go out: those
  emails are dropped.
- If the worker is down, emails wait in the queue and go out when it is back.

## Out of scope
- Channels other than email (Slack, SMS, webhooks).
- Digests, notification preferences or quiet hours.
- Reminders before a maintenance starts.
- Delivery tracking (opens, bounces).
