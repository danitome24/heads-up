import { Head, Link } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import SystemStatusBadge from '@/components/system-status-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { create, index, show } from '@/routes/systems';
import type { SystemListItem } from '@/types';

export default function SystemsIndex({
    systems,
}: {
    systems: SystemListItem[];
}) {
    const [search, setSearch] = useState('');
    const term = search.trim().toLowerCase();
    const visible = term
        ? systems.filter((system) => system.name.toLowerCase().includes(term))
        : systems;

    return (
        <>
            <Head title="Systems" />
            <div className="flex max-w-5xl flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Systems"
                        description="Everything incidents and maintenances are published on. Yours come first."
                    />
                    <Button asChild>
                        <Link href={create()}>New system</Link>
                    </Button>
                </div>

                {systems.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No systems yet.
                    </p>
                ) : (
                    <>
                        <div className="relative max-w-sm">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                type="search"
                                value={search}
                                onChange={(event) =>
                                    setSearch(event.target.value)
                                }
                                placeholder="Search by name"
                                aria-label="Search systems by name"
                                className="pl-9"
                            />
                        </div>

                        {visible.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No system matches “{search.trim()}”.
                            </p>
                        ) : (
                            <ul className="divide-y rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                                {visible.map((system) => (
                                    <li key={system.id}>
                                        <Link
                                            href={show(system)}
                                            className="flex items-center justify-between gap-4 p-4 hover:bg-accent"
                                        >
                                            <div className="min-w-0">
                                                <p className="flex items-center gap-2 font-medium">
                                                    {system.name}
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
                                                </p>
                                                {system.description && (
                                                    <p className="truncate text-sm text-muted-foreground">
                                                        {system.description}
                                                    </p>
                                                )}
                                            </div>
                                            <div className="flex shrink-0 flex-col items-end gap-1">
                                                <SystemStatusBadge
                                                    status={system.status}
                                                />
                                                <span className="text-xs text-muted-foreground">
                                                    {system.members_count}{' '}
                                                    {system.members_count === 1
                                                        ? 'member'
                                                        : 'members'}
                                                </span>
                                            </div>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </>
                )}
            </div>
        </>
    );
}

SystemsIndex.layout = {
    breadcrumbs: [{ title: 'Systems', href: index() }],
};
