import type { InertiaLinkProps } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import { cn, toUrl } from '@/lib/utils';

export type TabItem<T extends string = string> = {
    value: T;
    label: string;
    count?: number;
    /** Tabs with an href are links to other pages; the rest switch content in place. */
    href?: NonNullable<InertiaLinkProps['href']>;
};

/**
 * The app's horizontal tabs: used by the dashboard, a system's page and settings.
 */
export default function TabsNav<T extends string>({
    items,
    value,
    onChange,
    label,
}: {
    items: TabItem<T>[];
    value: T;
    onChange?: (value: T) => void;
    label: string;
}) {
    return (
        <nav
            aria-label={label}
            role="tablist"
            className="flex [scrollbar-width:none] gap-1 overflow-x-auto overflow-y-hidden shadow-[inset_0_-1px_0_var(--color-border)]"
        >
            {items.map((item) => {
                const active = item.value === value;
                const className = cn(
                    'inline-flex shrink-0 items-center gap-2 border-b-2 px-3 py-2.5 text-sm font-medium whitespace-nowrap transition-colors',
                    active
                        ? 'border-foreground text-foreground'
                        : 'border-transparent text-muted-foreground hover:border-muted-foreground/40 hover:text-foreground',
                );
                const content = (
                    <>
                        {item.label}
                        {item.count !== undefined && (
                            <span
                                className={cn(
                                    'rounded-full px-1.5 py-0.5 text-xs leading-none tabular-nums',
                                    active
                                        ? 'bg-foreground text-background'
                                        : 'bg-muted text-muted-foreground',
                                )}
                            >
                                {item.count}
                            </span>
                        )}
                    </>
                );

                return item.href ? (
                    <Link
                        key={toUrl(item.href)}
                        href={item.href}
                        role="tab"
                        aria-selected={active}
                        className={className}
                    >
                        {content}
                    </Link>
                ) : (
                    <button
                        key={item.value}
                        type="button"
                        role="tab"
                        aria-selected={active}
                        onClick={() => onChange?.(item.value)}
                        className={className}
                    >
                        {content}
                    </button>
                );
            })}
        </nav>
    );
}
