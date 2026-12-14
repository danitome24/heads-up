import { Head, Link } from '@inertiajs/react';
import {
    CircleAlert,
    CircleCheck,
    Server,
    ShieldCheck,
    Wrench,
} from 'lucide-react';
import EmptyState from '@/components/empty-state';
import PageHeader from '@/components/page-header';
import SystemList from '@/components/system-list';
import TabsNav from '@/components/tabs-nav';
import { Button } from '@/components/ui/button';
import UpcomingMaintenances from '@/components/upcoming-maintenances';
import { useTab } from '@/hooks/use-tab';
import { formatDateTime } from '@/lib/format-date';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { create, index } from '@/routes/systems';
import { show as showIncident } from '@/routes/systems/incidents';
import type {
    OpenIncidentSummary,
    SystemOverview,
    SystemStatus,
    UpcomingMaintenance,
} from '@/types';

const tabValues = ['status', 'yours', 'incidents', 'maintenances'] as const;
type Tab = (typeof tabValues)[number];

const severity: Record<SystemStatus, number> = {
    incident: 0,
    under_maintenance: 1,
    operational: 2,
};

function StatusBanner({
    systems,
    onShow,
}: {
    systems: SystemOverview[];
    onShow: (tab: Tab) => void;
}) {
    const affected = (status: SystemStatus) =>
        systems.filter((system) => system.status === status);
    const incidents = affected('incident');
    const maintenances = affected('under_maintenance');

    const banner =
        incidents.length > 0
            ? {
                  icon: CircleAlert,
                  title:
                      incidents.length === 1
                          ? '1 system has an incident'
                          : `${incidents.length} systems have an incident`,
                  names: incidents,
                  action: { label: 'See incidents', tab: 'incidents' as Tab },
                  className:
                      'border-red-200 bg-red-50 text-red-950 dark:border-red-900/60 dark:bg-red-950/30 dark:text-red-50',
                  iconClassName: 'text-red-600 dark:text-red-400',
              }
            : maintenances.length > 0
              ? {
                    icon: Wrench,
                    title:
                        maintenances.length === 1
                            ? '1 system is under maintenance'
                            : `${maintenances.length} systems are under maintenance`,
                    names: maintenances,
                    action: {
                        label: 'See maintenances',
                        tab: 'maintenances' as Tab,
                    },
                    className:
                        'border-sky-200 bg-sky-50 text-sky-950 dark:border-sky-900/60 dark:bg-sky-950/30 dark:text-sky-50',
                    iconClassName: 'text-sky-600 dark:text-sky-400',
                }
              : {
                    icon: CircleCheck,
                    title: 'All systems operational',
                    names: [],
                    action: null,
                    className:
                        'border-emerald-200 bg-emerald-50 text-emerald-950 dark:border-emerald-900/60 dark:bg-emerald-950/30 dark:text-emerald-50',
                    iconClassName: 'text-emerald-600 dark:text-emerald-400',
                };

    const action = banner.action;

    return (
        <div
            className={cn(
                'flex flex-wrap items-center justify-between gap-4 rounded-xl border px-5 py-4',
                banner.className,
            )}
        >
            <div className="flex items-center gap-3">
                <banner.icon
                    className={cn('size-6 shrink-0', banner.iconClassName)}
                />
                <div>
                    <p className="font-semibold">{banner.title}</p>
                    <p className="text-sm opacity-80">
                        {banner.names.length > 0
                            ? [
                                  banner.names.map((s) => s.name).join(' · '),
                                  incidents.length > 0 &&
                                      maintenances.length > 0 &&
                                      `${maintenances.length} more under maintenance`,
                              ]
                                  .filter(Boolean)
                                  .join(' — ')
                            : `${systems.length} ${systems.length === 1 ? 'system' : 'systems'} monitored`}
                    </p>
                </div>
            </div>
            {action && (
                <Button
                    variant="outline"
                    size="sm"
                    className="bg-background/60"
                    onClick={() => onShow(action.tab)}
                >
                    {action.label}
                </Button>
            )}
        </div>
    );
}

export default function Dashboard({
    systems,
    openIncidents,
    upcomingMaintenances,
}: {
    systems: SystemOverview[];
    openIncidents: OpenIncidentSummary[];
    upcomingMaintenances: UpcomingMaintenance[];
}) {
    const [tab, setTab] = useTab<Tab>('dashboard-tab', tabValues, 'status');
    const yours = systems.filter((s) => s.is_member || s.is_subscribed);
    const bySeverity = [...systems].sort(
        (a, b) => severity[a.status] - severity[b.status],
    );

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex max-w-5xl flex-col gap-6 p-4">
                <PageHeader
                    title="Dashboard"
                    description="Is everything OK, and what is coming up"
                    actions={
                        <Button asChild>
                            <Link href={create()}>New system</Link>
                        </Button>
                    }
                />

                <StatusBanner systems={systems} onShow={setTab} />

                <TabsNav
                    label="Dashboard"
                    value={tab}
                    onChange={setTab}
                    items={[
                        { value: 'status', label: 'All systems' },
                        {
                            value: 'yours',
                            label: 'Your systems',
                            count: yours.length,
                        },
                        {
                            value: 'incidents',
                            label: 'Open incidents',
                            count: openIncidents.length,
                        },
                        {
                            value: 'maintenances',
                            label: 'Maintenances',
                            count: upcomingMaintenances.length,
                        },
                    ]}
                />

                <div role="tabpanel">
                    {tab === 'status' &&
                        (systems.length === 0 ? (
                            <EmptyState
                                icon={Server}
                                title="No systems yet"
                                actions={
                                    <Button asChild>
                                        <Link href={create()}>
                                            Create the first system
                                        </Link>
                                    </Button>
                                }
                            >
                                A system is anything that can have an incident
                                or a maintenance: a service, a database, a
                                website.
                            </EmptyState>
                        ) : (
                            <div className="space-y-3">
                                <p className="text-sm text-muted-foreground">
                                    Every system and its status right now.
                                    Affected systems come first.
                                </p>
                                <SystemList systems={bySeverity} />
                            </div>
                        ))}

                    {tab === 'yours' &&
                        (yours.length === 0 ? (
                            <EmptyState
                                icon={Server}
                                title="You don't follow any system yet"
                                actions={
                                    <>
                                        <Button asChild>
                                            <Link href={create()}>
                                                Create a system
                                            </Link>
                                        </Button>
                                        <Button variant="outline" asChild>
                                            <Link href={index()}>
                                                Browse systems
                                            </Link>
                                        </Button>
                                    </>
                                }
                            >
                                <p>
                                    <strong className="text-foreground">
                                        Members
                                    </strong>{' '}
                                    are a system's team: they publish its
                                    incidents and maintenances. Create a system
                                    to become its first member.
                                </p>
                                <p className="mt-2">
                                    <strong className="text-foreground">
                                        Subscribers
                                    </strong>{' '}
                                    just want to know: open any system and
                                    subscribe to it.
                                </p>
                            </EmptyState>
                        ) : (
                            <div className="space-y-3">
                                <p className="text-sm text-muted-foreground">
                                    Systems you are a member of or subscribed
                                    to. You are emailed about their incidents
                                    and maintenances.
                                </p>
                                <SystemList systems={yours} />
                            </div>
                        ))}

                    {tab === 'incidents' &&
                        (openIncidents.length === 0 ? (
                            <EmptyState
                                icon={ShieldCheck}
                                title="No open incidents"
                            >
                                When a member publishes an incident on a system,
                                it shows up here until it is resolved.
                            </EmptyState>
                        ) : (
                            <ul className="divide-y overflow-hidden rounded-xl border">
                                {openIncidents.map((incident) => (
                                    <li key={incident.id}>
                                        <Link
                                            href={showIncident({
                                                system: incident.system.id,
                                                incident: incident.id,
                                            })}
                                            className="flex items-center justify-between gap-4 px-4 py-3.5 transition-colors hover:bg-muted/50"
                                        >
                                            <div className="min-w-0 space-y-0.5">
                                                <p className="truncate font-medium">
                                                    {incident.title}
                                                </p>
                                                <p className="truncate text-sm text-muted-foreground">
                                                    {incident.system.name} ·
                                                    open since{' '}
                                                    {formatDateTime(
                                                        incident.created_at,
                                                    )}
                                                </p>
                                            </div>
                                            <CircleAlert className="size-5 shrink-0 text-red-600 dark:text-red-400" />
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        ))}

                    {tab === 'maintenances' && (
                        <UpcomingMaintenances
                            maintenances={upcomingMaintenances}
                            emptyMessage="No maintenances scheduled"
                        />
                    )}
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
