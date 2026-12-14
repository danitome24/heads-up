import { Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import MaintenanceStatusBadge from '@/components/maintenance-status-badge';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/format-date';
import { create, show } from '@/routes/systems/maintenances';
import type { Maintenance, System } from '@/types';

/** A system's maintenances: the ongoing ones first, then the history. */
export default function SystemMaintenances({
    system,
    maintenances,
    canManage,
}: {
    system: System;
    maintenances: Maintenance[];
    canManage: boolean;
}) {
    const active = maintenances.filter(
        (m) => m.status === 'scheduled' || m.status === 'in_progress',
    );
    const history = maintenances.filter((m) => !active.includes(m));

    const list = (items: Maintenance[]) => (
        <ul className="divide-y overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            {items.map((maintenance) => (
                <li key={maintenance.id}>
                    <Link
                        href={show({
                            system: system.id,
                            maintenance: maintenance.id,
                        })}
                        className="flex items-center justify-between gap-4 p-4 hover:bg-muted/50"
                    >
                        <div className="min-w-0">
                            <p className="truncate font-medium">
                                {maintenance.title}
                            </p>
                            <p className="text-sm text-muted-foreground">
                                {formatDateTime(maintenance.scheduled_start)} –{' '}
                                {formatDateTime(maintenance.estimated_end)}
                            </p>
                        </div>
                        <MaintenanceStatusBadge status={maintenance.status} />
                    </Link>
                </li>
            ))}
        </ul>
    );

    return (
        <section className="space-y-4">
            <div className="flex items-start justify-between gap-4">
                <Heading
                    variant="small"
                    title="Maintenances"
                    description="Planned work on this system"
                />
                {canManage && (
                    <Button variant="outline" asChild>
                        <Link href={create({ system: system.id })}>
                            Schedule maintenance
                        </Link>
                    </Button>
                )}
            </div>
            {active.length > 0 ? (
                list(active)
            ) : (
                <p className="text-sm text-muted-foreground">
                    No maintenance scheduled or in progress.
                </p>
            )}
            {history.length > 0 && (
                <div className="space-y-2">
                    <p className="text-sm font-medium text-muted-foreground">
                        History
                    </p>
                    {list(history)}
                </div>
            )}
        </section>
    );
}
