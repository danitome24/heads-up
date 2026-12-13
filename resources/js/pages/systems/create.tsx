import { Head } from '@inertiajs/react';
import SystemController from '@/actions/App/Http/Controllers/SystemController';
import Heading from '@/components/heading';
import SystemForm from '@/components/system-form';
import { create, index } from '@/routes/systems';

export default function CreateSystem() {
    return (
        <>
            <Head title="New system" />
            <div className="p-4">
                <Heading
                    title="New system"
                    description="You will be its first member"
                />
                <SystemForm
                    action={SystemController.store.form()}
                    submitLabel="Create system"
                />
            </div>
        </>
    );
}

CreateSystem.layout = {
    breadcrumbs: [
        { title: 'Systems', href: index() },
        { title: 'New system', href: create() },
    ],
};
