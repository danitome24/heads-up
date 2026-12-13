const formatter = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
});

/**
 * Format an ISO 8601 timestamp from the server in the reader's locale and time zone.
 */
export function formatDateTime(iso: string): string {
    return formatter.format(new Date(iso));
}
