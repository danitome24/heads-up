import { formatDateTime } from '@/lib/format-date';
import type { Incident } from '@/types';

type Entry = {
    key: string;
    label: string;
    at: string;
    by: string | null;
    message: string | null;
};

/**
 * An incident's history, oldest first: published, each update, and resolved.
 */
export default function IncidentTimeline({ incident }: { incident: Incident }) {
    const entries: Entry[] = [
        {
            key: 'published',
            label: 'Published',
            at: incident.created_at,
            by: incident.author?.name ?? null,
            message: incident.description,
        },
        ...incident.updates.map((update) => ({
            key: `update-${update.id}`,
            label: 'Update',
            at: update.created_at,
            by: update.author?.name ?? null,
            message: update.message,
        })),
    ];

    if (incident.resolved_at) {
        entries.push({
            key: 'resolved',
            label: 'Resolved',
            at: incident.resolved_at,
            by: incident.resolved_by?.name ?? null,
            message: incident.closing_message,
        });
    }

    return (
        <ol className="space-y-4 border-l border-sidebar-border/70 pl-4 dark:border-sidebar-border">
            {entries.map((entry) => (
                <li key={entry.key} className="space-y-1">
                    <p className="text-sm text-muted-foreground">
                        <span className="font-medium text-foreground">
                            {entry.label}
                        </span>{' '}
                        ·{' '}
                        <time dateTime={entry.at}>
                            {formatDateTime(entry.at)}
                        </time>
                        {entry.by && <> · {entry.by}</>}
                    </p>
                    {entry.message && (
                        <p className="text-sm whitespace-pre-line">
                            {entry.message}
                        </p>
                    )}
                </li>
            ))}
        </ol>
    );
}
