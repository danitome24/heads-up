import { Link } from '@inertiajs/react';
import { formatDateTime } from '@/lib/format-date';
import { show } from '@/routes/systems/incidents';
import type { PastIncident, System } from '@/types';

export default function IncidentHistory({
    system,
    incidents,
}: {
    system: System;
    incidents: PastIncident[];
}) {
    if (incidents.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                No resolved incidents.
            </p>
        );
    }

    return (
        <ul className="divide-y overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            {incidents.map((incident) => (
                <li key={incident.id} className="p-4">
                    <Link
                        href={show({ system, incident })}
                        className="font-medium hover:underline"
                    >
                        {incident.title}
                    </Link>
                    <p className="text-sm text-muted-foreground">
                        {formatDateTime(incident.created_at)} –{' '}
                        {formatDateTime(incident.resolved_at)}
                    </p>
                </li>
            ))}
        </ul>
    );
}
