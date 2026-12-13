import { Link } from '@inertiajs/react';
import SystemStatusBadge from '@/components/system-status-badge';
import { show } from '@/routes/systems';
import type { SystemWithStatus } from '@/types';

export default function SystemStatusList({
    systems,
}: {
    systems: SystemWithStatus[];
}) {
    return (
        <ul className="divide-y rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            {systems.map((system) => (
                <li key={system.id}>
                    <Link
                        href={show(system)}
                        className="flex items-center justify-between gap-4 p-4 hover:bg-accent"
                    >
                        <div className="min-w-0">
                            <p className="font-medium">{system.name}</p>
                            {system.description && (
                                <p className="truncate text-sm text-muted-foreground">
                                    {system.description}
                                </p>
                            )}
                        </div>
                        <SystemStatusBadge status={system.status} />
                    </Link>
                </li>
            ))}
        </ul>
    );
}
