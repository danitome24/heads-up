import { Form } from '@inertiajs/react';
import type { RouteFormDefinition } from '@/wayfinder';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { System } from '@/types';

export default function SystemForm({
    action,
    system,
    submitLabel,
}: {
    action: RouteFormDefinition<'post'>;
    system?: System;
    submitLabel: string;
}) {
    return (
        <Form {...action} className="max-w-xl space-y-6">
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-2">
                        <Label htmlFor="name">Name</Label>
                        <Input
                            id="name"
                            name="name"
                            defaultValue={system?.name}
                            required
                            maxLength={255}
                            placeholder="e.g. Payments API"
                        />
                        <InputError message={errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="description">
                            Description (optional)
                        </Label>
                        <textarea
                            id="description"
                            name="description"
                            defaultValue={system?.description ?? ''}
                            rows={4}
                            maxLength={2000}
                            className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-base shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm"
                        />
                        <InputError message={errors.description} />
                    </div>

                    <Button
                        disabled={processing}
                        data-test="save-system-button"
                    >
                        {submitLabel}
                    </Button>
                </>
            )}
        </Form>
    );
}
