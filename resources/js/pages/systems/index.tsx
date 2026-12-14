import { Head, Link } from '@inertiajs/react';
import { Search, Server } from 'lucide-react';
import { useState } from 'react';
import EmptyState from '@/components/empty-state';
import PageHeader from '@/components/page-header';
import SystemList from '@/components/system-list';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';
import { create, index } from '@/routes/systems';
import type { SystemListItem } from '@/types';

export default function SystemsIndex({
    systems,
}: {
    systems: SystemListItem[];
}) {
    const [search, setSearch] = useState('');
    const [onlyYours, setOnlyYours] = useState(false);
    const term = search.trim().toLowerCase();
    const yoursCount = systems.filter(
        (s) => s.is_member || s.is_subscribed,
    ).length;
    const visible = systems.filter(
        (system) =>
            (!onlyYours || system.is_member || system.is_subscribed) &&
            system.name.toLowerCase().includes(term),
    );

    return (
        <>
            <Head title="Systems" />
            <div className="flex flex-col gap-6">
                <PageHeader
                    title="Systems"
                    description="Everything incidents and maintenances are published on. Yours come first."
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
                        <div className="flex flex-wrap items-center gap-3">
                            <div className="relative w-full max-w-sm">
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
                            <div
                                role="radiogroup"
                                aria-label="Show"
                                className="inline-flex rounded-lg border p-0.5 text-sm"
                            >
                                {[false, true].map((value) => (
                                    <button
                                        key={String(value)}
                                        type="button"
                                        role="radio"
                                        aria-checked={onlyYours === value}
                                        onClick={() => setOnlyYours(value)}
                                        className={cn(
                                            'rounded-md px-3 py-1 font-medium transition-colors',
                                            onlyYours === value
                                                ? 'bg-foreground text-background'
                                                : 'text-muted-foreground hover:text-foreground',
                                        )}
                                    >
                                        {value
                                            ? `Yours (${yoursCount})`
                                            : `All (${systems.length})`}
                                    </button>
                                ))}
                            </div>
                        </div>

                        {visible.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                {onlyYours && yoursCount === 0
                                    ? 'You are not a member of or subscribed to any system yet. Open one and subscribe, or create one.'
                                    : `No system matches “${search.trim()}”.`}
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
