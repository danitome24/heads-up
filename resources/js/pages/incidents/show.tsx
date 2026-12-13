import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import IncidentTimeline from '@/components/incident-timeline';
import OpenIncident from '@/components/open-incident';
import { Badge } from '@/components/ui/badge';
import { index, show } from '@/routes/systems';
import type { Incident, System } from '@/types';

export default function ShowIncident({
    system,
    incident,
    canManage,
}: {
    system: System;
    incident: Incident;
    canManage: boolean;
}) {
    return (
        <>
            <Head title={incident.title} />
            <div className="flex max-w-3xl flex-col gap-6 p-4">
                <Link
                    href={show(system)}
                    className="text-sm text-muted-foreground hover:underline"
                >
                    ← {system.name}
                </Link>
                {incident.status === 'open' ? (
                    <OpenIncident
                        system={system}
                        incident={incident}
                        canManage={canManage}
                    />
                ) : (
                    <>
                        <div className="flex items-start justify-between gap-4">
                            <Heading
                                title={incident.title}
                                description={`Incident on ${system.name}`}
                            />
                            <Badge variant="secondary">Resolved</Badge>
                        </div>
                        <IncidentTimeline incident={incident} />
                    </>
                )}
            </div>
        </>
    );
}

ShowIncident.layout = {
    breadcrumbs: [{ title: 'Systems', href: index() }],
};
