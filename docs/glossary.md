# Glossary

| Term | Definition | Not to be confused with / don't use |
|---|---|---|
| **System** | Anything that can have an incident or a maintenance: a service, a database, a website, a team's tool. It has a name and an optional description, and at least one member. | service, component, app, asset |
| **Member** | A registered user who belongs to a system's team. Members can act on the system and always hear about its events. | owner, admin, maintainer, subscriber |
| **Subscription** | The relation "*subscriber* wants to know what happens to *system*". It grants no permissions. | dependency, follow, watch, membership |
| **Subscriber** | The side of a subscription that wants to know: a registered **user**, or another **system** (a *system subscriber*). "Checkout is subscribed to API" means a problem on API affects Checkout, so Checkout's members and user subscribers need to know. | dependent, "depends on", upstream/downstream, contact |
| **Status** | What is going on in a system right now, derived and never stored: `Incident` (it has an open incident), `Under maintenance` (an in-progress maintenance and no open incident) or `Operational`. Shown on the [dashboard](specs/dashboard.md) and the systems pages. | the status of an incident (`open`, `resolved`) or of a maintenance; health, uptime |
| **Incident** | An unplanned problem on one system. Status: `open` or `resolved`. | outage, issue, alert, downtime |
| **Incident update** | A timestamped message added to an open incident to report progress. | editing the incident, comment, note |
| **Maintenance** | Planned work on one system, with a scheduled start and an estimated end (e.g. "database upgrade on 20/12, 02:00–06:00"). Status: `scheduled`, `in_progress`, `completed` or `cancelled`. | scheduled downtime, planned outage, intervention |
| **Event** | Something that happens to an incident or a maintenance and that its audience is told about: publish, update, resolve, start, complete, cancel. | — |
| **Audience** | The set of users who need to know about an event: the members and user subscribers of the incident's or maintenance's system, plus the members and user subscribers of the systems directly subscribed to it. One hop only, never a chain. It is calculated for each event and never stored. | subscribers (those of one system only), recipients list, mailing list |
| **Notification** | The email sent to one user of the audience about one event. Each user gets exactly one per event. | alert, message |
| **Author** | The member who published or changed an incident or a maintenance. | owner, admin |
