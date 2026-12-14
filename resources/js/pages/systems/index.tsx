import { Head, Link } from '@inertiajs/react';
import { Search, Server } from 'lucide-react';
import { useState } from 'react';
import EmptyState from '@/components/empty-state';
import PageHeader from '@/components/page-header';
import SystemList from '@/components/system-list';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { create, index } from '@/routes/systems';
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
                <PageHeader
                    title="Systems"
                    description="Every system incidents and maintenances are published on. Yours come first."
                    actions={
                        <Button asChild>
                            <Link href={create()}>New system</Link>
                        </Button>
                    }
                />

                {systems.length === 0 ? (
                    <EmptyState
                        icon={Server}
                        title="No systems yet"
                        actions={
                            <Button asChild>
                                <Link href={create()}>
                                    Create the first system
                                </Link>
                            </Button>
                        }
                    >
                        A system is anything that can have an incident or a
                        maintenance: a service, a database, a website.
                    </EmptyState>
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
                            <SystemList systems={visible} />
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
