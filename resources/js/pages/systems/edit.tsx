import { Head } from '@inertiajs/react';
import SystemController from '@/actions/App/Http/Controllers/SystemController';
import Heading from '@/components/heading';
import SystemForm from '@/components/system-form';
import { index } from '@/routes/systems';
import type { System } from '@/types';

export default function EditSystem({ system }: { system: System }) {
    return (
        <>
            <Head title={`Edit ${system.name}`} />
            <div className="p-4">
                <Heading title={`Edit ${system.name}`} />
                <SystemForm
                    action={SystemController.update.form(system)}
                    system={system}
                    submitLabel="Save"
                />
            </div>
        </>
    );
}

EditSystem.layout = {
    breadcrumbs: [{ title: 'Systems', href: index() }],
};
