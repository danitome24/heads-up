import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { create, index, show } from '@/routes/systems';
import type { SystemListItem } from '@/types';

export default function SystemsIndex({
    systems,
}: {
    systems: SystemListItem[];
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

                {systems.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No systems yet.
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
                                    <span className="shrink-0 text-sm text-muted-foreground">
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
