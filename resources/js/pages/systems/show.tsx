import { Form, Head, Link, usePage } from '@inertiajs/react';
import { CircleCheck, Pencil, Plus } from 'lucide-react';
import UserSubscriptionController from '@/actions/App/Http/Controllers/UserSubscriptionController';
import DeleteSystem from '@/components/delete-system';
import EventCard from '@/components/event-card';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import MaintenanceStatusBadge from '@/components/maintenance-status-badge';
import OpenIncident from '@/components/open-incident';
import PageHeader from '@/components/page-header';
import SystemMembers from '@/components/system-members';
import SystemStatusBadge from '@/components/system-status-badge';
import SystemSubscriptions from '@/components/system-subscriptions';
import TabsNav from '@/components/tabs-nav';
import type { TabItem } from '@/components/tabs-nav';
import { Button } from '@/components/ui/button';
import { useTab } from '@/hooks/use-tab';
import { formatDateTime } from '@/lib/format-date';
import { relativeTime } from '@/lib/relative-time';
import { cn } from '@/lib/utils';
import { report } from '@/routes';
import { edit } from '@/routes/systems';
import { show as showIncident } from '@/routes/systems/incidents';
import { show as showMaintenance } from '@/routes/systems/maintenances';
import type {
    Incident,
    Maintenance,
    Member,
    PastIncident,
    SystemReference,
    SystemWithStatus,
} from '@/types';

const tabValues = ['activity', 'subscriptions', 'team', 'settings'] as const;
type Tab = (typeof tabValues)[number];

export default function ShowSystem({
    system,
    members,
    canManage,
    canManageSubscriptions,
    isSubscribed,
    subscribedTo,
    subscribers,
    userSubscribers,
    subscribableSystems,
    openIncident,
    pastIncidents,
    maintenances,
}: {
    system: SystemWithStatus;
    members: Member[];
    canManage: boolean;
    canManageSubscriptions: boolean;
    isSubscribed: boolean;
    subscribedTo: SystemReference[];
    subscribers: SystemReference[];
    userSubscribers: Member[];
    subscribableSystems: SystemReference[];
    openIncident: Incident | null;
    pastIncidents: PastIncident[];
    maintenances: Maintenance[];
}) {
    const { errors } = usePage().props;
    const [tab, setTab] = useTab<Tab>(
        `system-${system.id}-tab`,
        canManage ? tabValues : tabValues.filter((t) => t !== 'settings'),
        'activity',
    );

    const tabs: TabItem<Tab>[] = [
        { value: 'activity', label: 'Activity' },
        {
            value: 'subscriptions',
            label: 'Subscriptions',
            count:
                userSubscribers.length +
                subscribers.length +
                subscribedTo.length,
        },
        { value: 'team', label: 'Team', count: members.length },
        ...(canManage ? [{ value: 'settings' as Tab, label: 'Settings' }] : []),
    ];

    return (
        <>
            <Head title={system.name} />
            <div className="flex flex-col gap-6">
                <PageHeader
                    title={
                        <>
                            {system.name}
                            <SystemStatusBadge status={system.status} />
                        </>
                    }
                    description={system.description ?? undefined}
                    meta={
                        canManage
                            ? 'You are a member: you can report on it and you are always notified.'
                            : isSubscribed
                              ? 'You are subscribed: you are emailed about its incidents and maintenances.'
                              : 'You are not notified about this system.'
                    }
                    actions={
                        canManage ? (
                            <Button asChild>
                                <Link
                                    href={report({
                                        query: { system: system.id },
                                    })}
                                >
                                    <Plus />
                                    Report on {system.name}
                                </Link>
                            </Button>
                        ) : (
                            <Form
                                {...(isSubscribed
                                    ? UserSubscriptionController.destroy.form(
                                          system,
                                      )
                                    : UserSubscriptionController.store.form(
                                          system,
                                      ))}
                                options={{ preserveScroll: true }}
                            >
                                {({ processing }) => (
                                    <Button
                                        variant={
                                            isSubscribed ? 'outline' : 'default'
                                        }
                                        disabled={processing}
                                        data-test="subscription-button"
                                    >
                                        {isSubscribed
                                            ? 'Unsubscribe'
                                            : 'Subscribe'}
                                    </Button>
                                )}
                            </Form>
                        )
                    }
                />
                <InputError message={errors.subscription} />

                <TabsNav
                    label={`${system.name} sections`}
                    items={tabs}
                    value={tab}
                    onChange={setTab}
                />

                <div role="tabpanel" className="space-y-10">
                    {tab === 'activity' && (
                        <Activity
                            system={system}
                            canManage={canManage}
                            openIncident={openIncident}
                            pastIncidents={pastIncidents}
                            maintenances={maintenances}
                        />
                    )}

                    {tab === 'subscriptions' && (
                        <SystemSubscriptions
                            system={system}
                            subscribedTo={subscribedTo}
                            subscribers={subscribers}
                            userSubscribers={userSubscribers}
                            subscribableSystems={subscribableSystems}
                            canManage={canManageSubscriptions}
                            error={errors.system}
                        />
                    )}

                    {tab === 'team' && (
                        <SystemMembers
                            system={system}
                            members={members}
                            canManage={canManage}
                        />
                    )}

                    {tab === 'settings' && canManage && (
                        <>
                            <section className="space-y-4">
                                <Heading
                                    variant="small"
                                    title="Name and description"
                                    description="How this system appears everywhere"
                                />
                                <Button variant="outline" asChild>
                                    <Link href={edit(system)}>
                                        <Pencil />
                                        Edit name and description
                                    </Link>
                                </Button>
                            </section>
                            <DeleteSystem
                                system={system}
                                subscribers={subscribers}
                            />
                        </>
                    )}
                </div>
            </div>
        </>
    );
}

function Label({ children }: { children: React.ReactNode }) {
    return (
        <h2 className="text-xs font-semibold tracking-widest text-muted-foreground uppercase">
            {children}
        </h2>
    );
}

type HistoryItem = {
    key: string;
    kind: 'incident' | 'maintenance';
    title: string;
    date: string;
    detail: string;
    href: ReturnType<typeof showIncident>;
    status?: Maintenance['status'];
};

function Activity({
    system,
    canManage,
    openIncident,
    pastIncidents,
    maintenances,
}: {
    system: SystemWithStatus;
    canManage: boolean;
    openIncident: Incident | null;
    pastIncidents: PastIncident[];
    maintenances: Maintenance[];
}) {
    const inProgress = maintenances.filter((m) => m.status === 'in_progress');
    const scheduled = maintenances
        .filter((m) => m.status === 'scheduled')
        .sort((a, b) => a.scheduled_start.localeCompare(b.scheduled_start));
    const history: HistoryItem[] = [
        ...pastIncidents.map((incident) => ({
            key: `incident-${incident.id}`,
            kind: 'incident' as const,
            title: incident.title,
            date: incident.resolved_at,
            detail: `${formatDateTime(incident.created_at)} – ${formatDateTime(incident.resolved_at)}`,
            href: showIncident({ system: system.id, incident: incident.id }),
        })),
        ...maintenances
            .filter((m) => m.status === 'completed' || m.status === 'cancelled')
            .map((maintenance) => ({
                key: `maintenance-${maintenance.id}`,
                kind: 'maintenance' as const,
                title: maintenance.title,
                date:
                    maintenance.completed_at ??
                    maintenance.cancelled_at ??
                    maintenance.scheduled_start,
                detail: `${formatDateTime(maintenance.scheduled_start)} – ${formatDateTime(maintenance.estimated_end)}`,
                href: showMaintenance({
                    system: system.id,
                    maintenance: maintenance.id,
                }),
                status: maintenance.status,
            })),
    ].sort((a, b) => b.date.localeCompare(a.date));

    return (
        <>
            <section className="space-y-3">
                <Label>Happening now</Label>
                {!openIncident && inProgress.length === 0 ? (
                    <div className="flex items-center gap-3 rounded-xl border border-dashed px-5 py-5 text-sm">
                        <CircleCheck className="size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <span>
                            Nothing is happening: no open incident and no
                            maintenance in progress.
                        </span>
                    </div>
                ) : (
                    <div className="space-y-3">
                        {openIncident && (
                            <OpenIncident
                                system={system}
                                incident={openIncident}
                                canManage={canManage}
                            />
                        )}
                        {inProgress.map((maintenance) => (
                            <EventCard
                                key={maintenance.id}
                                kind="maintenance"
                                system={system}
                                when={`Until about ${formatDateTime(maintenance.estimated_end)}`}
                                title={maintenance.title}
                                href={showMaintenance({
                                    system: system.id,
                                    maintenance: maintenance.id,
                                })}
                            >
                                <p className="line-clamp-2 text-sm text-muted-foreground">
                                    {maintenance.description}
                                </p>
                            </EventCard>
                        ))}
                    </div>
                )}
            </section>

            <section className="space-y-3">
                <Label>Coming up</Label>
                {scheduled.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No maintenance scheduled.
                    </p>
                ) : (
                    <ol className="divide-y overflow-hidden rounded-xl border">
                        {scheduled.map((maintenance) => (
                            <li key={maintenance.id}>
                                <Link
                                    href={showMaintenance({
                                        system: system.id,
                                        maintenance: maintenance.id,
                                    })}
                                    className="flex items-center justify-between gap-4 px-4 py-3 transition-colors hover:bg-muted/50"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate font-medium">
                                            {maintenance.title}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {formatDateTime(
                                                maintenance.scheduled_start,
                                            )}{' '}
                                            –{' '}
                                            {formatDateTime(
                                                maintenance.estimated_end,
                                            )}{' '}
                                            ·{' '}
                                            {relativeTime(
                                                maintenance.scheduled_start,
                                            )}
                                        </p>
                                    </div>
                                    <MaintenanceStatusBadge
                                        status={maintenance.status}
                                    />
                                </Link>
                            </li>
                        ))}
                    </ol>
                )}
            </section>

            <section className="space-y-3">
                <Label>History</Label>
                {history.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No past incidents or maintenances.
                    </p>
                ) : (
                    <ol className="relative space-y-1 border-l pl-5">
                        {history.map((item) => (
                            <li key={item.key} className="relative">
                                <span
                                    aria-hidden
                                    className={cn(
                                        'absolute top-4 -left-[25px] size-2.5 rounded-full border-2 border-background',
                                        item.kind === 'incident'
                                            ? 'bg-red-500'
                                            : 'bg-sky-500',
                                    )}
                                />
                                <Link
                                    href={item.href}
                                    className="block rounded-lg px-3 py-2 transition-colors hover:bg-muted/50"
                                >
                                    <p className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                        {item.kind === 'incident'
                                            ? 'Incident · resolved'
                                            : `Maintenance · ${item.status === 'cancelled' ? 'cancelled' : 'completed'}`}
                                    </p>
                                    <p className="font-medium">{item.title}</p>
                                    <p className="text-sm text-muted-foreground">
                                        {item.detail}
                                    </p>
                                </Link>
                            </li>
                        ))}
                    </ol>
                )}
            </section>
        </>
    );
}
