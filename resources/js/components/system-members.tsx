import { Form, usePage } from '@inertiajs/react';
import SystemMemberController from '@/actions/App/Http/Controllers/SystemMemberController';
import AddMemberForm from '@/components/add-member-form';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import type { Member, System } from '@/types';

/** A system's team: its members and, for members, the forms to add, remove or leave. */
export default function SystemMembers({
    system,
    members,
    canManage,
}: {
    system: System;
    members: Member[];
    canManage: boolean;
}) {
    const { auth, errors } = usePage().props;
    const canRemove = canManage && members.length > 1;

    return (
        <section className="space-y-4">
            <Heading
                variant="small"
                title="Members"
                description="The team that publishes this system's incidents and maintenances. Members are always notified."
            />
            <ul className="divide-y overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                {members.map((member) => {
                    const isMe = member.id === auth.user.id;

                    return (
                        <li
                            key={member.id}
                            className="flex items-center justify-between gap-4 p-4"
                        >
                            <div className="min-w-0">
                                <p className="font-medium">
                                    {member.name}
                                    {isMe && (
                                        <span className="text-muted-foreground">
                                            {' '}
                                            (you)
                                        </span>
                                    )}
                                </p>
                                <p className="truncate text-sm text-muted-foreground">
                                    {member.email}
                                </p>
                            </div>
                            {canRemove && (
                                <Form
                                    {...SystemMemberController.destroy.form({
                                        system,
                                        member,
                                    })}
                                    options={{ preserveScroll: true }}
                                    onBefore={() =>
                                        confirm(
                                            isMe
                                                ? `Leave ${system.name}?`
                                                : `Remove ${member.name} from ${system.name}?`,
                                        )
                                    }
                                >
                                    {({ processing }) => (
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            disabled={processing}
                                            data-test={
                                                isMe
                                                    ? 'leave-system-button'
                                                    : 'remove-member-button'
                                            }
                                        >
                                            {isMe ? 'Leave' : 'Remove'}
                                        </Button>
                                    )}
                                </Form>
                            )}
                        </li>
                    );
                })}
            </ul>
            <InputError message={errors.member} />
            {canManage && members.length === 1 && (
                <p className="text-sm text-muted-foreground">
                    A system needs at least one member. Add another member
                    before you leave.
                </p>
            )}
            {canManage && <AddMemberForm system={system} />}
        </section>
    );
}
