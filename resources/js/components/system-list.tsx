import { Link } from '@inertiajs/react';
import SystemStatusBadge from '@/components/system-status-badge';
import { Badge } from '@/components/ui/badge';
import { show } from '@/routes/systems';
import type { SystemOverview } from '@/types';

type Item = SystemOverview & { members_count?: number };

/**
 * Systems as rows: name, how the user relates to it, description and status.
 */
export default function SystemList({ systems }: { systems: Item[] }) {
    return (
        <ul className="divide-y overflow-hidden rounded-xl border">
            {systems.map((system) => (
                <li key={system.id}>
                    <Link
                        href={show(system)}
                        className="flex items-center justify-between gap-4 px-4 py-3.5 transition-colors hover:bg-muted/50"
                    >
                        <div className="min-w-0 space-y-0.5">
                            <p className="flex flex-wrap items-center gap-2 font-medium">
                                {system.name}
                                {system.is_member && (
                                    <Badge variant="secondary">Member</Badge>
                                )}
                                {system.is_subscribed && (
                                    <Badge variant="outline">Subscribed</Badge>
                                )}
                            </p>
                            {system.description && (
                                <p className="truncate text-sm text-muted-foreground">
                                    {system.description}
                                </p>
                            )}
                        </div>
                        <div className="flex shrink-0 flex-col items-end gap-1">
                            <SystemStatusBadge status={system.status} />
                            {system.members_count !== undefined && (
                                <span className="text-xs text-muted-foreground">
                                    {system.members_count}{' '}
                                    {system.members_count === 1
                                        ? 'member'
                                        : 'members'}
                                </span>
                            )}
                        </div>
                    </Link>
                </li>
            ))}
        </ul>
    );
}
