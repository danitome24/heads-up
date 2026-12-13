import { Form } from '@inertiajs/react';
import { useState } from 'react';
import SystemController from '@/actions/App/Http/Controllers/SystemController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { System } from '@/types';

export default function DeleteSystem({ system }: { system: System }) {
    const [confirmation, setConfirmation] = useState('');

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title="Remove system"
                description="Remove this system and its memberships"
            />
            <div className="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10">
                <div className="relative space-y-0.5 text-red-600 dark:text-red-100">
                    <p className="font-medium">Warning</p>
                    <p className="text-sm">
                        This cannot be undone. Nobody is notified.
                    </p>
                </div>

                <Dialog onOpenChange={() => setConfirmation('')}>
                    <DialogTrigger asChild>
                        <Button
                            variant="destructive"
                            data-test="delete-system-button"
                        >
                            Remove system
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogTitle>Remove {system.name}?</DialogTitle>
                        <DialogDescription>
                            The system and its memberships will be removed
                            permanently. Type <strong>{system.name}</strong> to
                            confirm.
                        </DialogDescription>

                        <Form
                            {...SystemController.destroy.form(system)}
                            options={{ preserveScroll: true }}
                            className="space-y-6"
                        >
                            {({ resetAndClearErrors, processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label
                                            htmlFor="confirmation"
                                            className="sr-only"
                                        >
                                            System name
                                        </Label>
                                        <Input
                                            id="confirmation"
                                            name="confirmation"
                                            value={confirmation}
                                            onChange={(e) =>
                                                setConfirmation(e.target.value)
                                            }
                                            placeholder={system.name}
                                            autoComplete="off"
                                        />
                                        <InputError
                                            message={errors.confirmation}
                                        />
                                    </div>

                                    <DialogFooter className="gap-2">
                                        <DialogClose asChild>
                                            <Button
                                                variant="secondary"
                                                onClick={() =>
                                                    resetAndClearErrors()
                                                }
                                            >
                                                Cancel
                                            </Button>
                                        </DialogClose>

                                        <Button
                                            variant="destructive"
                                            disabled={
                                                processing ||
                                                confirmation !== system.name
                                            }
                                            asChild
                                        >
                                            <button
                                                type="submit"
                                                data-test="confirm-delete-system-button"
                                            >
                                                Remove system
                                            </button>
                                        </Button>
                                    </DialogFooter>
                                </>
                            )}
                        </Form>
                    </DialogContent>
                </Dialog>
            </div>
        </div>
    );
}
