/** An ISO 8601 date as the value of a `datetime-local` input, in the browser's time zone. */
export function toDateTimeLocal(iso: string): string {
    const date = new Date(iso);
    const pad = (n: number) => String(n).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

/** A `datetime-local` value (browser time zone) as an ISO 8601 date with its offset. */
export function fromDateTimeLocal(value: unknown): unknown {
    if (typeof value !== 'string' || value === '') {
        return value;
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? value : date.toISOString();
}
