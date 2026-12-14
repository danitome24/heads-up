import { Head, Link } from '@inertiajs/react';
import { CalendarCheck, CircleCheck } from 'lucide-react';
import EventCard from '@/components/event-card';
import SystemStatusBadge from '@/components/system-status-badge';
import { Button } from '@/components/ui/button';
import { useTab } from '@/hooks/use-tab';
import { formatDateTime } from '@/lib/format-date';
import { relativeTime } from '@/lib/relative-time';
import { cn } from '@/lib/utils';
import { report } from '@/routes';
import { index as systemsIndex, show as showSystem } from '@/routes/systems';
import { show as showIncident } from '@/routes/systems/incidents';
import { show as showMaintenance } from '@/routes/systems/maintenances';
import type {
    FeedIncident,
    SystemOverview,
    SystemStatus,
    UpcomingMaintenance,
} from '@/types';

const scopes = ['everything', 'yours'] as const;
type Scope = (typeof scopes)[number];

const severity: Record<SystemStatus, number> = {
    incident: 0,
    under_maintenance: 1,
    operational: 2,
};

const dayFormatter = new Intl.DateTimeFormat(undefined, {
    weekday: 'short',
    day: 'numeric',
    month: 'short',
});
const timeFormatter = new Intl.DateTimeFormat(undefined, {
    timeStyle: 'short',
});

function SectionTitle({
    children,
    aside,
}: {
    children: React.ReactNode;
    aside?: React.ReactNode;
}) {
    return (
        <div className="flex items-baseline justify-between gap-4">
            <h2 className="text-xs font-semibold tracking-widest text-muted-foreground uppercase">
                {children}
            </h2>
            {aside}
        </div>
    );
}

function summary(incidents: number, inProgress: number): string {
    if (incidents === 0 && inProgress === 0) {
        return 'All quiet. Every system is operational.';
    }

    return [
        incidents > 0 &&
            `${incidents} open ${incidents === 1 ? 'incident' : 'incidents'}`,
        inProgress > 0 &&
            `${inProgress} ${inProgress === 1 ? 'maintenance' : 'maintenances'} in progress`,
    ]
        .filter(Boolean)
        .join(' · ');
}

export default function Now({
    systems,
    openIncidents,
    maintenances,
}: {
    systems: SystemOverview[];
    openIncidents: FeedIncident[];
    maintenances: UpcomingMaintenance[];
}) {
    const [scope, setScope] = useTab<Scope>('now-scope', scopes, 'everything');
    const yours = new Set(
        systems.filter((s) => s.is_member || s.is_subscribed).map((s) => s.id),
    );
    const inScope = (systemId: number) =>
        scope === 'everything' || yours.has(systemId);

    const incidents = openIncidents.filter((i) => inScope(i.system.id));
    const inProgress = maintenances.filter(
        (m) => m.status === 'in_progress' && inScope(m.system.id),
    );
    const scheduled = maintenances.filter(
        (m) => m.status === 'scheduled' && inScope(m.system.id),
    );
    const shownSystems = systems
        .filter((s) => inScope(s.id))
        .sort((a, b) => severity[a.status] - severity[b.status]);
    const quiet = incidents.length === 0 && inProgress.length === 0;

    return (
        <>
            <Head title="Now" />
            <div className="flex flex-col gap-10">
                <header className="flex flex-wrap items-end justify-between gap-4">
                    <div className="space-y-1">
                        <h1 className="text-3xl font-semibold tracking-tight">
                            Now
                        </h1>
                        <p
                            className={cn(
                                'text-sm',
                                incidents.length > 0
                                    ? 'text-red-700 dark:text-red-400'
                                    : 'text-muted-foreground',
                            )}
                        >
                            {summary(incidents.length, inProgress.length)}
                        </p>
                    </div>
                    <div
                        role="radiogroup"
                        aria-label="Show"
                        className="inline-flex rounded-lg border p-0.5 text-sm"
                    >
                        {scopes.map((value) => (
                            <button
                                key={value}
                                type="button"
                                role="radio"
                                aria-checked={scope === value}
                                onClick={() => setScope(value)}
                                className={cn(
                                    'rounded-md px-3 py-1 font-medium transition-colors',
                                    scope === value
                                        ? 'bg-foreground text-background'
                                        : 'text-muted-foreground hover:text-foreground',
                                )}
                            >
                                {value === 'everything'
                                    ? 'Everything'
                                    : `Your systems (${yours.size})`}
                            </button>
                        ))}
                    </div>
                </header>

                <section className="space-y-3">
                    <SectionTitle>Happening now</SectionTitle>
                    {quiet ? (
                        <div className="flex items-center gap-3 rounded-xl border border-dashed px-5 py-6">
                            <CircleCheck className="size-6 shrink-0 text-emerald-600 dark:text-emerald-400" />
                            <div className="text-sm">
                                <p className="font-medium">
                                    Nothing is happening right now.
                                </p>
                                <p className="text-muted-foreground">
                                    If something breaks on one of your systems,{' '}
                                    <Link
                                        href={report({
                                            query: { type: 'incident' },
                                        })}
                                        className="font-medium text-foreground underline underline-offset-4"
                                    >
                                        report an incident
                                    </Link>
                                    .
                                </p>
                            </div>
                        </div>
                    ) : (
                        <div className="space-y-3">
                            {incidents.map((incident) => {
                                const href = showIncident({
                                    system: incident.system.id,
                                    incident: incident.id,
                                });

                                return (
                                    <EventCard
                                        key={`incident-${incident.id}`}
                                        kind="incident"
                                        system={incident.system}
                                        when={`Opened ${relativeTime(incident.created_at)}`}
                                        title={incident.title}
                                        href={href}
                                        actions={
                                            incident.can_manage ? (
                                                <Button size="sm" asChild>
                                                    <Link href={href}>
                                                        Add update or resolve
                                                    </Link>
                                                </Button>
                                            ) : (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    asChild
                                                >
                                                    <Link href={href}>
                                                        Follow it
                                                    </Link>
                                                </Button>
                                            )
                                        }
                                    >
                                        {incident.latest_update ? (
                                            <div className="border-l-2 pl-3 text-sm">
                                                <p className="text-xs text-muted-foreground">
                                                    Latest update ·{' '}
                                                    {relativeTime(
                                                        incident.latest_update
                                                            .created_at,
                                                    )}
                                                    {incident.updates_count >
                                                        1 &&
                                                        ` · ${incident.updates_count} updates`}
                                                </p>
                                                <p className="line-clamp-2">
                                                    {
                                                        incident.latest_update
                                                            .message
                                                    }
                                                </p>
                                            </div>
                                        ) : (
                                            <p className="line-clamp-2 text-sm text-muted-foreground">
                                                {incident.description}
                                            </p>
                                        )}
                                    </EventCard>
                                );
                            })}
                            {inProgress.map((maintenance) => (
                                <EventCard
                                    key={`maintenance-${maintenance.id}`}
                                    kind="maintenance"
                                    system={maintenance.system}
                                    when={`Until about ${formatDateTime(maintenance.estimated_end)}`}
                                    title={maintenance.title}
                                    href={showMaintenance({
                                        system: maintenance.system.id,
                                        maintenance: maintenance.id,
                                    })}
                                >
                                    <p className="text-sm text-muted-foreground">
                                        Started{' '}
                                        {relativeTime(
                                            maintenance.scheduled_start,
                                        )}
                                    </p>
                                </EventCard>
                            ))}
                        </div>
                    )}
                </section>

                <section className="space-y-3">
                    <SectionTitle
                        aside={
                            <Link
                                href={report({
                                    query: { type: 'maintenance' },
                                })}
                                className="text-sm text-muted-foreground hover:text-foreground"
                            >
                                Schedule maintenance
                            </Link>
                        }
                    >
                        Coming up
                    </SectionTitle>
                    {scheduled.length === 0 ? (
                        <div className="flex items-center gap-3 rounded-xl border border-dashed px-5 py-4 text-sm text-muted-foreground">
                            <CalendarCheck className="size-5 shrink-0" />
                            No maintenance scheduled.
                        </div>
                    ) : (
                        <ol className="divide-y overflow-hidden rounded-xl border">
                            {scheduled.map((maintenance) => (
                                <li key={maintenance.id}>
                                    <Link
                                        href={showMaintenance({
                                            system: maintenance.system.id,
                                            maintenance: maintenance.id,
                                        })}
                                        className="flex items-center gap-4 px-4 py-3 transition-colors hover:bg-muted/50"
                                    >
                                        <div className="w-32 shrink-0">
                                            <p className="text-sm font-semibold">
                                                {dayFormatter.format(
                                                    new Date(
                                                        maintenance.scheduled_start,
                                                    ),
                                                )}
                                            </p>
                                            <p className="text-xs text-muted-foreground tabular-nums">
                                                {timeFormatter.format(
                                                    new Date(
                                                        maintenance.scheduled_start,
                                                    ),
                                                )}
                                                –
                                                {timeFormatter.format(
                                                    new Date(
                                                        maintenance.estimated_end,
                                                    ),
                                                )}
                                            </p>
                                        </div>
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate font-medium">
                                                {maintenance.title}
                                            </p>
                                            <p className="truncate text-sm text-muted-foreground">
                                                {maintenance.system.name} ·{' '}
                                                {relativeTime(
                                                    maintenance.scheduled_start,
                                                )}
                                            </p>
                                        </div>
                                    </Link>
                                </li>
                            ))}
                        </ol>
                    )}
                </section>

                <section className="space-y-3">
                    <SectionTitle
                        aside={
                            <Link
                                href={systemsIndex()}
                                className="text-sm text-muted-foreground hover:text-foreground"
                            >
                                All systems
                            </Link>
                        }
                    >
                        Systems
                    </SectionTitle>
                    {shownSystems.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            {scope === 'yours'
                                ? 'You are not a member of or subscribed to any system yet. Open a system to subscribe, or create one.'
                                : 'No systems yet.'}
                        </p>
                    ) : (
                        <ul className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            {shownSystems.map((system) => (
                                <li key={system.id}>
                                    <Link
                                        href={showSystem(system.id)}
                                        className="flex items-center justify-between gap-3 rounded-lg border px-3 py-2.5 transition-colors hover:bg-muted/50"
                                    >
                                        <span className="truncate text-sm font-medium">
                                            {system.name}
                                        </span>
                                        <SystemStatusBadge
                                            status={system.status}
                                            className="text-xs"
                                        />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </>
    );
}
