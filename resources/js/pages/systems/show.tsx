import { Form, Head, Link, usePage } from '@inertiajs/react';
import SystemMemberController from '@/actions/App/Http/Controllers/SystemMemberController';
import UserSubscriptionController from '@/actions/App/Http/Controllers/UserSubscriptionController';
import AddMemberForm from '@/components/add-member-form';
import DeleteSystem from '@/components/delete-system';
import Heading from '@/components/heading';
import IncidentHistory from '@/components/incident-history';
import InputError from '@/components/input-error';
import OpenIncident from '@/components/open-incident';
import PublishIncidentForm from '@/components/publish-incident-form';
import SystemMaintenances from '@/components/system-maintenances';
import SystemStatusBadge from '@/components/system-status-badge';
import SystemSubscriptions from '@/components/system-subscriptions';
import { Button } from '@/components/ui/button';
import { edit, index } from '@/routes/systems';
import type {
    Incident,
    Maintenance,
    Member,
    PastIncident,
    SystemReference,
    SystemWithStatus,
} from '@/types';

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
    const { auth, errors } = usePage().props;
    const canRemove = canManage && members.length > 1;

    return (
        <>
            <Head title={system.name} />
            <div className="flex max-w-3xl flex-col gap-8 p-4">
                <div className="flex items-start justify-between gap-4">
                    <div>
                        <Heading
                            title={system.name}
                            description={system.description ?? undefined}
                        />
                        <SystemStatusBadge
                            status={system.status}
                            className="-mt-6"
                        />
                    </div>
                    <div className="flex shrink-0 items-center gap-2">
                        {canManage ? (
                            <>
                                <span className="text-sm text-muted-foreground">
                                    Notified as a member
                                </span>
                                <Button variant="outline" asChild>
                                    <Link href={edit(system)}>Edit</Link>
                                </Button>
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
                        )}
                    </div>
                </div>
                <InputError message={errors.subscription} />

                <section className="space-y-4">
                    <Heading
                        variant="small"
                        title="Open incident"
                        description="An unplanned problem on this system"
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
                            </p>
                            {canManage && (
                                <PublishIncidentForm system={system} />
                            )}
                        </>
                    )}
                </section>

                <section className="space-y-4">
                    <Heading
                        variant="small"
                        title="Incident history"
                        description="Resolved incidents, newest first"
                    />
                    <IncidentHistory
                        system={system}
                        incidents={pastIncidents}
                    />
                </section>

                <SystemMaintenances
                    system={system}
                    maintenances={maintenances}
                    canManage={canManage}
                />

                <section className="space-y-4">
                    <Heading
                        variant="small"
                        title="Members"
                        description="The team that can act on this system"
                    />
                    <ul className="divide-y rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        {members.map((member) => {
                            const isMe = member.id === auth.user.id;

                            return (
                                <li
                                    key={member.id}
                                    className="flex items-center justify-between gap-4 p-4"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium">
                                            {member.name}
                                            {isMe && (
                                                <span className="text-muted-foreground">
                                                    {' '}
                                                    (you)
                                                </span>
                                            )}
                                        </p>
                                        <p className="truncate text-sm text-muted-foreground">
                                            {member.email}
                                        </p>
                                    </div>
                                    {canRemove && (
                                        <Form
                                            {...SystemMemberController.destroy.form(
                                                {
                                                    system,
                                                    member,
                                                },
                                            )}
                                            options={{ preserveScroll: true }}
                                            onBefore={() =>
                                                confirm(
                                                    isMe
                                                        ? `Leave ${system.name}?`
                                                        : `Remove ${member.name} from ${system.name}?`,
                                                )
                                            }
                                        >
                                            {({ processing }) => (
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    disabled={processing}
                                                    data-test={
                                                        isMe
                                                            ? 'leave-system-button'
                                                            : 'remove-member-button'
                                                    }
                                                >
                                                    {isMe ? 'Leave' : 'Remove'}
                                                </Button>
                                            )}
                                        </Form>
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                    <InputError message={errors.member} />
                    {canManage && members.length === 1 && (
                        <p className="text-sm text-muted-foreground">
                            A system needs at least one member. Add another
                            member before you leave.
                        </p>
                    )}
                    {canManage && <AddMemberForm system={system} />}
                </section>

                <SystemSubscriptions
                    system={system}
                    subscribedTo={subscribedTo}
                    subscribers={subscribers}
                    subscribableSystems={subscribableSystems}
                    canManage={canManageSubscriptions}
                    error={errors.system}
                />

                {canManage && (
                    <DeleteSystem system={system} subscribers={subscribers} />
                )}
            </div>
        </>
    );
}

ShowSystem.layout = {
    breadcrumbs: [{ title: 'Systems', href: index() }],
};
