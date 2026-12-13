import { Head, Link } from '@inertiajs/react';
import DeleteSystem from '@/components/delete-system';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { edit, index } from '@/routes/systems';
import type { Member, System } from '@/types';

export default function ShowSystem({
    system,
    members,
    canManage,
}: {
    system: System;
    members: Member[];
    canManage: boolean;
}) {
    return (
        <>
            <Head title={system.name} />
            <div className="flex max-w-3xl flex-col gap-8 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title={system.name}
                        description={system.description ?? undefined}
                    />
                    {canManage && (
                        <Button variant="outline" asChild>
                            <Link href={edit(system)}>Edit</Link>
                        </Button>
                    )}
                </div>

                <section className="space-y-4">
                    <Heading
                        variant="small"
                        title="Members"
                        description="The team that can act on this system"
                    />
                    <ul className="divide-y rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        {members.map((member) => (
                            <li key={member.id} className="p-4">
                                <p className="font-medium">{member.name}</p>
                                <p className="text-sm text-muted-foreground">
                                    {member.email}
                                </p>
                            </li>
                        ))}
                    </ul>
                </section>

                {canManage && <DeleteSystem system={system} />}
            </div>
        </>
    );
}

ShowSystem.layout = {
    breadcrumbs: [{ title: 'Systems', href: index() }],
};
