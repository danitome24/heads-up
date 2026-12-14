import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

/**
 * What to show when a list is empty: what it would hold and what to do about it.
 */
export default function EmptyState({
    icon: Icon,
    title,
    children,
    actions,
}: {
    icon: LucideIcon;
    title: string;
    children?: ReactNode;
    actions?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center gap-3 rounded-xl border border-dashed px-6 py-10 text-center">
            <span className="flex size-10 items-center justify-center rounded-full bg-muted">
                <Icon className="size-5 text-muted-foreground" />
            </span>
            <p className="font-medium">{title}</p>
            {children && (
                <div className="max-w-md text-sm text-muted-foreground">
                    {children}
                </div>
            )}
            {actions && (
                <div className="flex flex-wrap justify-center gap-2 pt-1">
                    {actions}
                </div>
            )}
        </div>
    );
}
