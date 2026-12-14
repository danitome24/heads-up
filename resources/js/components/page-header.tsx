import type { ReactNode } from 'react';

/**
 * The top of a page: its title, what it is for, and its main actions on the right.
 */
export default function PageHeader({
    title,
    description,
    meta,
    actions,
}: {
    title: ReactNode;
    description?: ReactNode;
    meta?: ReactNode;
    actions?: ReactNode;
}) {
    return (
        <header className="flex flex-wrap items-start justify-between gap-4">
            <div className="min-w-0 space-y-1">
                <h1 className="flex flex-wrap items-center gap-3 text-3xl font-semibold tracking-tight">
                    {title}
                </h1>
                {description && (
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
                {meta && (
                    <div className="flex flex-wrap items-center gap-2 pt-1 text-xs text-muted-foreground">
                        {meta}
                    </div>
                )}
            </div>
            {actions && (
                <div className="flex shrink-0 items-center gap-2">
                    {actions}
                </div>
            )}
        </header>
    );
}
