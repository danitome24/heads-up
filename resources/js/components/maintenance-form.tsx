import { Form } from '@inertiajs/react';
import type { FormDataConvertible } from '@inertiajs/core';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { fromDateTimeLocal, toDateTimeLocal } from '@/lib/dates';
import type { Maintenance } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

/**
 * Publish or edit a maintenance. Once it is in progress only the description and
 * estimated end can change, so the title and scheduled start are not sent.
 */
export default function MaintenanceForm({
    action,
    maintenance,
    submitLabel,
}: {
    action: RouteFormDefinition<'post'>;
    maintenance?: Maintenance;
    submitLabel: string;
}) {
    const started = maintenance?.status === 'in_progress';

    return (
        <Form
            {...action}
            transform={(data) =>
                Object.fromEntries(
                    Object.entries(data).map(([key, value]) => [
                        key,
                        key === 'scheduled_start' || key === 'estimated_end'
                            ? fromDateTimeLocal(value)
                            : value,
                    ]),
                ) as Record<string, FormDataConvertible>
            }
            className="max-w-xl space-y-6"
        >
            {({ processing, errors }) => (
                <>
                    <InputError message={errors.maintenance} />

                    {!started && (
                        <div className="grid gap-2">
                            <Label htmlFor="title">Title</Label>
                            <Input
                                id="title"
                                name="title"
                                defaultValue={maintenance?.title}
                                required
                                maxLength={255}
                                placeholder="e.g. Database upgrade"
                            />
                            <InputError message={errors.title} />
                        </div>
                    )}

                    <div className="grid gap-2">
                        <Label htmlFor="description">Description</Label>
                        <textarea
                            id="description"
                            name="description"
                            defaultValue={maintenance?.description ?? ''}
                            required
                            rows={4}
                            maxLength={5000}
                            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
                        />
                        <InputError message={errors.description} />
                    </div>

                    <div className="grid gap-4 sm:grid-cols-2">
                        {!started && (
                            <div className="grid gap-2">
                                <Label htmlFor="scheduled_start">
                                    Scheduled start
                                </Label>
                                <Input
                                    id="scheduled_start"
                                    name="scheduled_start"
                                    type="datetime-local"
                                    defaultValue={
                                        maintenance &&
                                        toDateTimeLocal(
                                            maintenance.scheduled_start,
                                        )
                                    }
                                    required
                                />
                                <InputError message={errors.scheduled_start} />
                            </div>
                        )}

                        <div className="grid gap-2">
                            <Label htmlFor="estimated_end">Estimated end</Label>
                            <Input
                                id="estimated_end"
                                name="estimated_end"
                                type="datetime-local"
                                defaultValue={
                                    maintenance &&
                                    toDateTimeLocal(maintenance.estimated_end)
                                }
                                required
                            />
                            <InputError message={errors.estimated_end} />
                        </div>
                    </div>

                    <Button
                        disabled={processing}
                        data-test="save-maintenance-button"
                    >
                        {submitLabel}
                    </Button>
                </>
            )}
        </Form>
    );
}
