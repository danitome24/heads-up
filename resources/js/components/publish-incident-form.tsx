import { Form } from '@inertiajs/react';
import IncidentController from '@/actions/App/Http/Controllers/IncidentController';
import InputError from '@/components/input-error';
import TextareaField from '@/components/textarea-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { System } from '@/types';

export default function PublishIncidentForm({ system }: { system: System }) {
    return (
        <Form
            {...IncidentController.store.form(system)}
            options={{ preserveScroll: true }}
            resetOnSuccess
            className="space-y-4 rounded-xl border border-sidebar-border/70 p-4 dark:border-sidebar-border"
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="incident-title">Title</Label>
                        <Input
                            id="incident-title"
                            name="title"
                            required
                            maxLength={255}
                            placeholder="e.g. Database is down"
                        />
                        <InputError message={errors.title} />
                    </div>
                    <TextareaField
                        id="incident-description"
                        name="description"
                        label="Description"
                        placeholder="What is happening?"
                        required
                        error={errors.description}
                    />
                    <InputError message={errors.incident} />
                    <Button
                        variant="destructive"
                        disabled={processing}
                        data-test="publish-incident-button"
                    >
                        Publish incident
                    </Button>
                </>
            )}
        </Form>
    );
}
