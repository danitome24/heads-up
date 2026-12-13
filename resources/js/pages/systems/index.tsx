import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { create, index, show } from '@/routes/systems';
import type { SystemListItem } from '@/types';

const tabs = [
    { value: 'all', label: 'All', href: index() },
    {
        value: 'mine',
        label: 'Mine',
        href: index({ query: { filter: 'mine' } }),
    },
    {
        value: 'subscribed',
        label: 'Subscribed',
        href: index({ query: { filter: 'subscribed' } }),
    },
] as const;

export default function SystemsIndex({
    systems,
    filter,
}: {
    systems: SystemListItem[];
    filter: 'all' | 'mine' | 'subscribed';
}) {
    return (
        <>
            <Head title="Systems" />
            <div className="flex flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Systems"
                        description="Everything incidents and maintenances are published on"
                    />
                    <Button asChild>
                        <Link href={create()}>New system</Link>
                    </Button>
                </div>

                <nav className="flex gap-1 border-b">
                    {tabs.map((tab) => (
                        <Link
                            key={tab.value}
                            href={tab.href}
                            className={cn(
                                '-mb-px border-b-2 px-3 py-2 text-sm',
                                filter === tab.value
                                    ? 'border-foreground font-medium'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {tab.label}
                        </Link>
                    ))}
                </nav>

                {systems.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {filter === 'mine'
                            ? 'You are not a member of any system yet.'
                            : filter === 'subscribed'
                              ? 'You are not subscribed to any system yet.'
                              : 'No systems yet.'}
                    </p>
                ) : (
                    <ul className="divide-y rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        {systems.map((system) => (
                            <li key={system.id}>
                                <Link
                                    href={show(system)}
                                    className="flex items-center justify-between gap-4 p-4 hover:bg-accent"
                                >
                                    <div className="min-w-0">
                                        <p className="font-medium">
                                            {system.name}
                                        </p>
                                        {system.description && (
                                            <p className="truncate text-sm text-muted-foreground">
                                                {system.description}
                                            </p>
                                        )}
                                    </div>
                                    <span className="flex shrink-0 items-center gap-2 text-sm text-muted-foreground">
                                        {system.is_member && (
                                            <Badge variant="secondary">
                                                Member
                                            </Badge>
                                        )}
                                        {system.is_subscribed && (
                                            <Badge variant="outline">
                                                Subscribed
                                            </Badge>
                                        )}
                                        {system.members_count}{' '}
                                        {system.members_count === 1
                                            ? 'member'
                                            : 'members'}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </>
    );
}

SystemsIndex.layout = {
    breadcrumbs: [{ title: 'Systems', href: index() }],
};
