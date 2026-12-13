import { Head } from '@inertiajs/react';
import MaintenanceController from '@/actions/App/Http/Controllers/MaintenanceController';
import Heading from '@/components/heading';
import MaintenanceForm from '@/components/maintenance-form';
import { index } from '@/routes/systems';
import type { System } from '@/types';

export default function CreateMaintenance({
    system,
}: {
    system: Pick<System, 'id' | 'name'>;
}) {
    return (
        <>
            <Head title={`Schedule maintenance on ${system.name}`} />
            <div className="p-4">
                <Heading
                    title="Schedule maintenance"
                    description={`Planned work on ${system.name}`}
                />
                <MaintenanceForm
                    action={MaintenanceController.store.form({
                        system: system.id,
                    })}
                    submitLabel="Schedule maintenance"
                />
            </div>
        </>
    );
}

CreateMaintenance.layout = {
    breadcrumbs: [{ title: 'Systems', href: index() }],
};
