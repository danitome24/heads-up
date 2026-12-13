import { Link } from '@inertiajs/react';
import MaintenanceStatusBadge from '@/components/maintenance-status-badge';
import { formatDateTime } from '@/lib/format-date';
import { show } from '@/routes/systems/maintenances';
import type { UpcomingMaintenance } from '@/types';

const dayFormatter = new Intl.DateTimeFormat(undefined, {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
});

/**
 * Scheduled and in-progress maintenances, grouped by the day they start.
 */
export default function UpcomingMaintenances({
    maintenances,
    emptyMessage,
}: {
    maintenances: UpcomingMaintenance[];
    emptyMessage: string;
}) {
    if (maintenances.length === 0) {
        return <p className="text-sm text-muted-foreground">{emptyMessage}</p>;
    }

    const days = new Map<string, UpcomingMaintenance[]>();

    for (const maintenance of maintenances) {
        const day = dayFormatter.format(new Date(maintenance.scheduled_start));
        days.set(day, [...(days.get(day) ?? []), maintenance]);
    }

    return (
        <div className="flex flex-col gap-4">
            {[...days].map(([day, items]) => (
                <section key={day} className="flex flex-col gap-2">
                    <h3 className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                        {day}
                    </h3>
                    <ul className="divide-y rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        {items.map((maintenance) => (
                            <li key={maintenance.id}>
                                <Link
                                    href={show({
                                        system: maintenance.system.id,
                                        maintenance: maintenance.id,
                                    })}
                                    className="flex items-center justify-between gap-4 p-4 hover:bg-accent"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate font-medium">
                                            {maintenance.title}
                                        </p>
                                        <p className="truncate text-sm text-muted-foreground">
                                            {maintenance.system.name} ·{' '}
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
                </section>
            ))}
        </div>
    );
}
