import type { InertiaLinkProps } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';
import { show as showSystem } from '@/routes/systems';

const kinds = {
    incident: {
        label: 'Incident',
        bar: 'bg-red-500',
        dot: 'bg-red-500',
        text: 'text-red-700 dark:text-red-400',
    },
    maintenance: {
        label: 'Maintenance',
        bar: 'bg-sky-500',
        dot: 'bg-sky-500',
        text: 'text-sky-700 dark:text-sky-400',
    },
};

/**
 * One event in the feed: what kind it is, on which system, when, and what can be done.
 */
export default function EventCard({
    kind,
    system,
    when,
    title,
    href,
    children,
    actions,
}: {
    kind: keyof typeof kinds;
    system: { id: number; name: string };
    when: ReactNode;
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    children?: ReactNode;
    actions?: ReactNode;
}) {
    const style = kinds[kind];

    return (
        <article className="relative overflow-hidden rounded-xl border bg-card">
            <span
                aria-hidden
                className={cn('absolute inset-y-0 left-0 w-1', style.bar)}
            />
            <div className="space-y-3 py-4 pr-4 pl-5">
                <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div className="flex items-center gap-2">
                        <span
                            className={cn(
                                'inline-flex items-center gap-1.5 font-semibold tracking-wide uppercase',
                                style.text,
                            )}
                        >
                            <span
                                className={cn(
                                    'size-1.5 rounded-full',
                                    style.dot,
                                )}
                            />
                            {style.label}
                        </span>
                        <span className="text-muted-foreground">·</span>
                        <Link
                            href={showSystem(system.id)}
                            className="font-medium hover:underline"
                        >
                            {system.name}
                        </Link>
                    </div>
                    <span className="text-muted-foreground">{when}</span>
                </div>
                <h3 className="text-lg leading-snug font-semibold">
                    <Link href={href} className="hover:underline">
                        {title}
                    </Link>
                </h3>
                {children}
                {actions && (
                    <div className="flex flex-wrap gap-2 pt-1">{actions}</div>
                )}
            </div>
        </article>
    );
}
