# Who needs to know

## Purpose
This is the core of heads-up. For each event on an incident or a maintenance, it decides
which users must be told: the **audience**. The people of the system itself need to know, and
so do the people of the systems that use it directly. The impact stops there: propagating it
along a chain would end up notifying almost everyone about everything.

## Behavior
The audience of an event on system **S** is:

1. the [members](members.md) and user subscribers of S, plus
2. the members and user subscribers of every system **directly** subscribed to S.

Only one hop. The people of a system subscribed to one of those systems are not included.

The audience is calculated each time an event is notified, from the members and
subscriptions as they are at that moment. It is never stored.

### Example
- API is subscribed to Database. Checkout is subscribed to API.
- Luis is a member of Database. Pere is a member of API.
- Ana is subscribed to Checkout. Marta is subscribed to API and to Checkout.

```
Ana, Marta ──► Checkout ──► API ──► Database
                Marta ──────┘ ▲        ▲
                       Pere (member)  Luis (member)
```

| Incident on | Audience | Why |
|---|---|---|
| Database | Luis, Pere, Marta | Database's people + API's people (API is subscribed to Database) |
| API | Pere, Marta, Ana | API's people + Checkout's people |
| Checkout | Ana, Marta | Checkout's people only |

Ana does not hear about Database: Checkout is not subscribed to Database directly. Marta
reaches the API incident twice (subscribed to API and to Checkout) but gets one notification.

## Business rules
- **Direction:** impact goes from a system to the systems subscribed to it, never the other
  way. An incident on Checkout does not reach Database's or API's people.
- **One hop:** no chains. If Checkout's people need to know about Database, Checkout must
  subscribe to Database directly.
- **Members always count:** a system's members are in its audience without subscribing (they
  cannot be subscribers of their own system).
- **Deduplication:** a user appears in the audience at most once per event, whatever the
  reasons they are in it (e.g. member of one system and subscriber of another that is
  subscribed to it).
- **The author is not excluded:** if the author is in the audience, they are notified too.
- Only users are notified. Systems only mark who else is affected.

## Edge cases and errors
- Two systems subscribed to each other: an event on either reaches the people of both, once.
- A subscription or membership made between two events of the same incident or maintenance
  counts from the next event on. A removed one stops counting from the next event on.

## Out of scope
- Notifying along chains of systems.
- Showing the audience before publishing (preview).
- Showing the audience anywhere in the UI: it is only used to [notify](notifications.md) each
  event.
- Filtering the audience by event type or by the user's preferences.
