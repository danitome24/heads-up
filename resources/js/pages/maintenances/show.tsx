import { Form, Head, Link, usePage } from '@inertiajs/react';
import MaintenanceController from '@/actions/App/Http/Controllers/MaintenanceController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import MaintenanceStatusBadge from '@/components/maintenance-status-badge';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format-date';
import { index, show } from '@/routes/systems';
import { edit } from '@/routes/systems/maintenances';
import type { Maintenance, System } from '@/types';

export default function ShowMaintenance({
    system,
    maintenance,
    can,
}: {
    system: Pick<System, 'id' | 'name'>;
    maintenance: Maintenance;
    can: { update: boolean; cancel: boolean; complete: boolean };
}) {
    const { errors } = usePage().props;
    const route = { system: system.id, maintenance: maintenance.id };

    return (
        <>
            <Head title={maintenance.title} />
            <div className="flex max-w-3xl flex-col gap-8 p-4">
                <div className="flex items-start justify-between gap-4">
                    <div className="space-y-2">
                        <MaintenanceStatusBadge status={maintenance.status} />
                        <Heading
                            title={maintenance.title}
                            description={`Maintenance on ${system.name}`}
                        />
                    </div>
                    <div className="flex gap-2">
                        {can.update && (
                            <Button variant="outline" asChild>
                                <Link href={edit(route)}>Edit</Link>
                            </Button>
                        )}
                        {can.complete && (
                            <Form
                                {...MaintenanceController.complete.form(route)}
                                onBefore={() =>
                                    confirm(
                                        `Mark ${maintenance.title} completed?`,
                                    )
                                }
                            >
                                {({ processing }) => (
                                    <Button
                                        disabled={processing}
                                        data-test="complete-maintenance-button"
                                    >
                                        Mark completed
                                    </Button>
                                )}
                            </Form>
                        )}
                        {can.cancel && (
                            <Form
                                {...MaintenanceController.cancel.form(route)}
                                onBefore={() =>
                                    confirm(`Cancel ${maintenance.title}?`)
                                }
                            >
                                {({ processing }) => (
                                    <Button
                                        variant="destructive"
                                        disabled={processing}
                                        data-test="cancel-maintenance-button"
                                    >
                                        Cancel maintenance
                                    </Button>
                                )}
                            </Form>
                        )}
                    </div>
                </div>
                <InputError message={errors.maintenance} />

                <dl className="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt className="text-sm text-muted-foreground">
                            Scheduled start
                        </dt>
                        <dd>{formatDateTime(maintenance.scheduled_start)}</dd>
                    </div>
                    <div>
                        <dt className="text-sm text-muted-foreground">
                            Estimated end
                        </dt>
                        <dd>{formatDateTime(maintenance.estimated_end)}</dd>
                    </div>
                    {maintenance.started_at && (
                        <div>
                            <dt className="text-sm text-muted-foreground">
                                Started
                            </dt>
                            <dd>{formatDateTime(maintenance.started_at)}</dd>
                        </div>
                    )}
                    {maintenance.completed_at && (
                        <div>
                            <dt className="text-sm text-muted-foreground">
                                Completed
                            </dt>
                            <dd>{formatDateTime(maintenance.completed_at)}</dd>
                        </div>
                    )}
                    {maintenance.cancelled_at && (
                        <div>
                            <dt className="text-sm text-muted-foreground">
                                Cancelled
                            </dt>
                            <dd>{formatDateTime(maintenance.cancelled_at)}</dd>
                        </div>
                    )}
                </dl>

                <p className="whitespace-pre-line">{maintenance.description}</p>

                <Link
                    href={show(system.id)}
                    className="text-sm text-muted-foreground underline"
                >
                    Back to {system.name}
                </Link>
            </div>
        </>
    );
}

ShowMaintenance.layout = {
    breadcrumbs: [{ title: 'Systems', href: index() }],
};
