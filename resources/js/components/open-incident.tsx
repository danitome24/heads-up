import { Form, Link, usePage } from '@inertiajs/react';
import IncidentController from '@/actions/App/Http/Controllers/IncidentController';
import IncidentUpdateController from '@/actions/App/Http/Controllers/IncidentUpdateController';
import IncidentTimeline from '@/components/incident-timeline';
import InputError from '@/components/input-error';
import TextareaField from '@/components/textarea-field';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { show } from '@/routes/systems/incidents';
import type { Incident, System } from '@/types';

/**
 * The system's open incident, with its timeline and, for members, the forms to add an update
 * and to resolve it.
 */
export default function OpenIncident({
    system,
    incident,
    canManage,
}: {
    system: System;
    incident: Incident;
    canManage: boolean;
}) {
    const { errors } = usePage().props;

    return (
        <div className="space-y-6 rounded-xl border border-red-200 p-4 dark:border-red-900/60">
            <div className="flex items-start justify-between gap-4">
                <h3 className="font-semibold">
                    <Link href={show({ system, incident })}>
                        {incident.title}
                    </Link>
                </h3>
                <Badge variant="destructive">Open</Badge>
            </div>

            <IncidentTimeline incident={incident} />
            <InputError message={errors.incident} />

            {canManage && (
                <div className="grid gap-6 md:grid-cols-2">
                    <Form
                        {...IncidentUpdateController.store.form({
                            system,
                            incident,
                        })}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        className="space-y-2"
                    >
                        {({ processing, errors }) => (
                            <>
                                <TextareaField
                                    id="update-message"
                                    name="message"
                                    label="Add an update"
                                    placeholder="What is the progress?"
                                    required
                                    error={errors.message}
                                />
                                <Button
                                    variant="outline"
                                    disabled={processing}
                                    data-test="add-incident-update-button"
                                >
                                    Add update
                                </Button>
                            </>
                        )}
                    </Form>

                    <Form
                        {...IncidentController.resolve.form({
                            system,
                            incident,
                        })}
                        options={{ preserveScroll: true }}
                        onBefore={() => confirm(`Resolve "${incident.title}"?`)}
                        className="space-y-2"
                    >
                        {({ processing, errors }) => (
                            <>
                                <TextareaField
                                    id="closing-message"
                                    name="closing_message"
                                    label="Closing message (optional)"
                                    placeholder="How was it solved?"
                                    error={errors.closing_message}
                                />
                                <Button
                                    disabled={processing}
                                    data-test="resolve-incident-button"
                                >
                                    Resolve
                                </Button>
                            </>
                        )}
                    </Form>
                </div>
            )}
        </div>
    );
}
