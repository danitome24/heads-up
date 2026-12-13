import { Head } from '@inertiajs/react';
import MaintenanceController from '@/actions/App/Http/Controllers/MaintenanceController';
import Heading from '@/components/heading';
import MaintenanceForm from '@/components/maintenance-form';
import { index } from '@/routes/systems';
import type { Maintenance, System } from '@/types';

export default function EditMaintenance({
    system,
    maintenance,
}: {
    system: Pick<System, 'id' | 'name'>;
    maintenance: Maintenance;
}) {
    return (
        <>
            <Head title={`Edit ${maintenance.title}`} />
            <div className="p-4">
                <Heading
                    title={`Edit ${maintenance.title}`}
                    description={
                        maintenance.status === 'in_progress'
                            ? 'In progress: only the description and estimated end can change'
                            : `Planned work on ${system.name}`
                    }
                />
                <MaintenanceForm
                    action={MaintenanceController.update.form({
                        system: system.id,
                        maintenance: maintenance.id,
                    })}
                    maintenance={maintenance}
                    submitLabel="Save"
                />
            </div>
        </>
    );
}

EditMaintenance.layout = {
    breadcrumbs: [{ title: 'Systems', href: index() }],
};
