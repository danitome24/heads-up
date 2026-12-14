import { Form, Head, Link, usePage } from '@inertiajs/react';
import { CalendarClock, CircleAlert, CircleCheck, Pencil } from 'lucide-react';
import UserSubscriptionController from '@/actions/App/Http/Controllers/UserSubscriptionController';
import DeleteSystem from '@/components/delete-system';
import Heading from '@/components/heading';
import IncidentHistory from '@/components/incident-history';
import InputError from '@/components/input-error';
import MaintenanceStatusBadge from '@/components/maintenance-status-badge';
import OpenIncident from '@/components/open-incident';
import PageHeader from '@/components/page-header';
import PublishIncidentForm from '@/components/publish-incident-form';
import SystemMaintenances from '@/components/system-maintenances';
import SystemMembers from '@/components/system-members';
import SystemStatusBadge from '@/components/system-status-badge';
import SystemSubscriptions from '@/components/system-subscriptions';
import TabsNav from '@/components/tabs-nav';
import type { TabItem } from '@/components/tabs-nav';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useTab } from '@/hooks/use-tab';
import { formatDateTime } from '@/lib/format-date';
import { edit, index } from '@/routes/systems';
import { show as showIncident } from '@/routes/systems/incidents';
import {
    create as createMaintenance,
    show as showMaintenance,
} from '@/routes/systems/maintenances';
import type {
    Incident,
    Maintenance,
    Member,
    PastIncident,
    SystemReference,
    SystemWithStatus,
} from '@/types';

const tabValues = [
    'overview',
    'incidents',
    'maintenances',
    'subscriptions',
    'members',
    'settings',
] as const;
type Tab = (typeof tabValues)[number];

export default function ShowSystem({
    system,
    members,
    canManage,
    canManageSubscriptions,
    isSubscribed,
    subscribedTo,
    subscribers,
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
    subscribableSystems: SystemReference[];
    openIncident: Incident | null;
    pastIncidents: PastIncident[];
    maintenances: Maintenance[];
}) {
    const { errors } = usePage().props;
    const [tab, setTab] = useTab<Tab>(
        `system-${system.id}-tab`,
        canManage ? tabValues : tabValues.filter((t) => t !== 'settings'),
        'overview',
    );
    const ongoing = maintenances.filter(
        (m) => m.status === 'scheduled' || m.status === 'in_progress',
    );

    const tabs: TabItem<Tab>[] = [
        { value: 'overview', label: 'Overview' },
        {
            value: 'incidents',
            label: 'Incidents',
            count: openIncident ? 1 : undefined,
        },
        {
            value: 'maintenances',
            label: 'Maintenances',
            count: ongoing.length || undefined,
        },
        { value: 'subscriptions', label: 'Subscriptions' },
        { value: 'members', label: 'Members', count: members.length },
        ...(canManage ? [{ value: 'settings' as Tab, label: 'Settings' }] : []),
    ];

    return (
        <>
            <Head title={system.name} />
            <div className="flex max-w-4xl flex-col gap-6 p-4">
                <PageHeader
                    title={
                        <>
                            {system.name}
                            <SystemStatusBadge status={system.status} />
                        </>
                    }
                    description={system.description ?? undefined}
                    meta={
                        canManage ? (
                            <Badge variant="secondary">
                                You are a member · always notified
                            </Badge>
                        ) : isSubscribed ? (
                            <Badge variant="outline">
                                You are subscribed · notified by email
                            </Badge>
                        ) : (
                            <span>
                                You are not notified about this system.
                                Subscribe to hear about its incidents and
                                maintenances.
                            </span>
                        )
                    }
                    actions={
                        canManage ? (
                            <>
                                <Button variant="outline" asChild>
                                    <Link
                                        href={createMaintenance({
                                            system: system.id,
                                        })}
                                    >
                                        Schedule maintenance
                                    </Link>
                                </Button>
                                {!openIncident && (
                                    <Button onClick={() => setTab('incidents')}>
                                        Publish incident
                                    </Button>
                                )}
                            </>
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

                <div role="tabpanel" className="space-y-8">
                    {tab === 'overview' && (
                        <Overview
                            system={system}
                            openIncident={openIncident}
                            ongoing={ongoing}
                            subscribedTo={subscribedTo}
                            subscribers={subscribers}
                            onShow={setTab}
                        />
                    )}

                    {tab === 'incidents' && (
                        <>
                            <section className="space-y-4">
                                <Heading
                                    variant="small"
                                    title="Open incident"
                                    description="An unplanned problem on this system. There is at most one at a time."
                                />
                                {openIncident ? (
                                    <OpenIncident
                                        system={system}
                                        incident={openIncident}
                                        canManage={canManage}
                                    />
                                ) : (
                                    <>
                                        <p className="text-sm text-muted-foreground">
                                            No open incident.
                                            {canManage &&
                                                ' Publish one below if something is wrong: its audience is emailed.'}
                                        </p>
                                        {canManage && (
                                            <PublishIncidentForm
                                                system={system}
                                            />
                                        )}
                                    </>
                                )}
                            </section>
                            <section className="space-y-4">
                                <Heading
                                    variant="small"
                                    title="History"
                                    description="Resolved incidents, newest first"
                                />
                                <IncidentHistory
                                    system={system}
                                    incidents={pastIncidents}
                                />
                            </section>
                        </>
                    )}

                    {tab === 'maintenances' && (
                        <SystemMaintenances
                            system={system}
                            maintenances={maintenances}
                            canManage={canManage}
                        />
                    )}

                    {tab === 'subscriptions' && (
                        <SystemSubscriptions
                            system={system}
                            subscribedTo={subscribedTo}
                            subscribers={subscribers}
                            subscribableSystems={subscribableSystems}
                            canManage={canManageSubscriptions}
                            error={errors.system}
                        />
                    )}

                    {tab === 'members' && (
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

function Overview({
    system,
    openIncident,
    ongoing,
    subscribedTo,
    subscribers,
    onShow,
}: {
    system: SystemWithStatus;
    openIncident: Incident | null;
    ongoing: Maintenance[];
    subscribedTo: SystemReference[];
    subscribers: SystemReference[];
    onShow: (tab: Tab) => void;
}) {
    const nothingGoingOn = !openIncident && ongoing.length === 0;

    return (
        <>
            <section className="space-y-4">
                <Heading
                    variant="small"
                    title="Now and next"
                    description="Its open incident and its scheduled or in-progress maintenances"
                />
                {nothingGoingOn ? (
                    <div className="flex items-center gap-3 rounded-xl border px-4 py-3.5">
                        <CircleCheck className="size-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <p className="text-sm">
                            Operational: no open incident and no maintenance
                            scheduled.
                        </p>
                    </div>
                ) : (
                    <ul className="divide-y overflow-hidden rounded-xl border">
                        {openIncident && (
                            <li>
                                <Link
                                    href={showIncident({
                                        system: system.id,
                                        incident: openIncident.id,
                                    })}
                                    className="flex items-center gap-3 px-4 py-3.5 transition-colors hover:bg-muted/50"
                                >
                                    <CircleAlert className="size-5 shrink-0 text-red-600 dark:text-red-400" />
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate font-medium">
                                            {openIncident.title}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            Incident open since{' '}
                                            {formatDateTime(
                                                openIncident.created_at,
                                            )}
                                        </p>
                                    </div>
                                    <Badge variant="destructive">Open</Badge>
                                </Link>
                            </li>
                        )}
                        {ongoing.map((maintenance) => (
                            <li key={maintenance.id}>
                                <Link
                                    href={showMaintenance({
                                        system: system.id,
                                        maintenance: maintenance.id,
                                    })}
                                    className="flex items-center gap-3 px-4 py-3.5 transition-colors hover:bg-muted/50"
                                >
                                    <CalendarClock className="size-5 shrink-0 text-sky-600 dark:text-sky-400" />
                                    <div className="min-w-0 flex-1">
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
                                            )}
                                        </p>
                                    </div>
                                    <MaintenanceStatusBadge
                                        status={maintenance.status}
                                    />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </section>

            <section className="space-y-4">
                <Heading
                    variant="small"
                    title="Impact"
                    description="Who else hears about this system's events"
                />
                <div className="grid gap-4 sm:grid-cols-2">
                    <button
                        type="button"
                        onClick={() => onShow('subscriptions')}
                        className="rounded-xl border px-4 py-3.5 text-left transition-colors hover:bg-muted/50"
                    >
                        <p className="text-2xl font-semibold tabular-nums">
                            {subscribers.length}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {subscribers.length === 1
                                ? 'system subscribed to it: its people hear about this system'
                                : 'systems subscribed to it: their people hear about this system'}
                        </p>
                    </button>
                    <button
                        type="button"
                        onClick={() => onShow('subscriptions')}
                        className="rounded-xl border px-4 py-3.5 text-left transition-colors hover:bg-muted/50"
                    >
                        <p className="text-2xl font-semibold tabular-nums">
                            {subscribedTo.length}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {subscribedTo.length === 1
                                ? 'system this one is subscribed to'
                                : 'systems this one is subscribed to'}
                        </p>
                    </button>
                </div>
            </section>
        </>
    );
}

ShowSystem.layout = {
    breadcrumbs: [{ title: 'Systems', href: index() }],
};
