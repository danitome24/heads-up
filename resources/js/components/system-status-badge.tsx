import { cn } from '@/lib/utils';
import type { SystemStatus } from '@/types';

export const systemStatusLabels: Record<SystemStatus, string> = {
    operational: 'Operational',
    under_maintenance: 'Under maintenance',
    incident: 'Incident',
};

const dotColors: Record<SystemStatus, string> = {
    operational: 'bg-emerald-500',
    under_maintenance: 'bg-sky-500',
    incident: 'bg-red-500',
};

const textColors: Record<SystemStatus, string> = {
    operational: 'text-emerald-700 dark:text-emerald-400',
    under_maintenance: 'text-sky-700 dark:text-sky-400',
    incident: 'text-red-700 dark:text-red-400',
};

export default function SystemStatusBadge({
    status,
    className,
}: {
    status: SystemStatus;
    className?: string;
}) {
    return (
        <span
            className={cn(
                'inline-flex shrink-0 items-center gap-1.5 text-sm font-medium',
                textColors[status],
                className,
            )}
        >
            <span
                aria-hidden
                className={cn('size-2 rounded-full', dotColors[status])}
            />
            {systemStatusLabels[status]}
        </span>
    );
}
