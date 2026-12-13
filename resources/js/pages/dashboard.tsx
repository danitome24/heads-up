import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import SystemStatusList from '@/components/system-status-list';
import { Button } from '@/components/ui/button';
import UpcomingMaintenances from '@/components/upcoming-maintenances';
import { formatDateTime } from '@/lib/format-date';
import { dashboard } from '@/routes';
import { create, index } from '@/routes/systems';
import { show as showIncident } from '@/routes/systems/incidents';
import type {
    OpenIncidentSummary,
    SystemWithStatus,
    UpcomingMaintenance,
} from '@/types';

export default function Dashboard({
    memberSystems,
    subscribedSystems,
    openIncidents,
    upcomingMaintenances,
}: {
    memberSystems: SystemWithStatus[];
    subscribedSystems: SystemWithStatus[];
    openIncidents: OpenIncidentSummary[];
    upcomingMaintenances: UpcomingMaintenance[];
}) {
    const hasSystems = memberSystems.length > 0 || subscribedSystems.length > 0;

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex max-w-5xl flex-col gap-10 p-4">
                {hasSystems && (
                    <div className="grid gap-10 lg:grid-cols-2">
                        <section className="flex flex-col gap-3">
                            <Heading
                                variant="small"
                                title="Open incidents"
                                description="On the systems you are a member of or subscribed to"
                            />
                            {openIncidents.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No open incidents.
                                </p>
                            ) : (
                                <ul className="divide-y rounded-xl border border-red-200 dark:border-red-900/60">
                                    {openIncidents.map((incident) => (
                                        <li key={incident.id}>
                                            <Link
                                                href={showIncident({
                                                    system: incident.system.id,
                                                    incident: incident.id,
                                                })}
                                                className="flex flex-col gap-0.5 p-4 hover:bg-accent"
                                            >
                                                <p className="truncate font-medium">
                                                    {incident.title}
                                                </p>
                                                <p className="truncate text-sm text-muted-foreground">
                                                    {incident.system.name} ·
                                                    since{' '}
                                                    {formatDateTime(
                                                        incident.created_at,
                                                    )}
                                                </p>
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>
                        <section className="flex flex-col gap-3">
                            <Heading
                                variant="small"
                                title="Upcoming maintenances"
                                description="Scheduled or in progress on the same systems"
                            />
                            <UpcomingMaintenances
                                maintenances={upcomingMaintenances}
                                emptyMessage="No maintenances scheduled."
                            />
                        </section>
                    </div>
                )}

                <section className="flex flex-col gap-3">
                    <div className="flex items-start justify-between gap-4">
                        <Heading
                            variant="small"
                            title="Your systems"
                            description="The systems you are a member of"
                        />
                        {memberSystems.length > 0 && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={create()}>New system</Link>
                            </Button>
                        )}
                    </div>
                    {memberSystems.length === 0 ? (
                        <div className="flex flex-col items-start gap-4 rounded-xl border border-dashed p-6">
                            <div className="space-y-1">
                                <p className="font-medium">
                                    You are not a member of any system yet
                                </p>
                                <p className="max-w-prose text-sm text-muted-foreground">
                                    A member belongs to a system's team: they
                                    publish its incidents and maintenances,
                                    manage the system and always hear about what
                                    happens to it. Create a system to become its
                                    first member, or browse the systems and ask
                                    one of their members to add you.
                                </p>
                            </div>
                            <div className="flex gap-2">
                                <Button asChild>
                                    <Link href={create()}>Create a system</Link>
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href={index()}>Browse systems</Link>
                                </Button>
                            </div>
                        </div>
                    ) : (
                        <SystemStatusList systems={memberSystems} />
                    )}
                </section>

                <section className="flex flex-col gap-3">
                    <Heading
                        variant="small"
                        title="Subscribed systems"
                        description="The systems you want to hear about"
                    />
                    {subscribedSystems.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            You are not subscribed to any system. Open a system
                            in the{' '}
                            <Link
                                href={index()}
                                className="font-medium text-foreground underline underline-offset-4"
                            >
                                systems list
                            </Link>{' '}
                            and subscribe to hear about its incidents and
                            maintenances.
                        </p>
                    ) : (
                        <SystemStatusList systems={subscribedSystems} />
                    )}
                </section>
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
