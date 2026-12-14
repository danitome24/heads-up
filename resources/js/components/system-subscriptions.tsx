import { Form, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import SystemSubscriptionController from '@/actions/App/Http/Controllers/SystemSubscriptionController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import UserRow from '@/components/user-row';
import { show } from '@/routes/systems';
import type { Member, System, SystemReference } from '@/types';

export default function SystemSubscriptions({
    system,
    subscribedTo,
    subscribers,
    userSubscribers,
    subscribableSystems,
    canManage,
    error,
}: {
    system: System;
    subscribedTo: SystemReference[];
    subscribers: SystemReference[];
    userSubscribers: Member[];
    subscribableSystems: SystemReference[];
    canManage: boolean;
    error?: string;
}) {
    const { auth } = usePage().props;

    return (
        <section className="space-y-6">
            <div className="space-y-4">
                <Heading
                    variant="small"
                    title="User subscribers"
                    description="People who asked to hear about this system's events"
                />
                {userSubscribers.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No user is subscribed to this system.
                    </p>
                ) : (
                    <ul className="divide-y overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
                        {userSubscribers.map((subscriber) => (
                            <UserRow
                                key={subscriber.id}
                                user={subscriber}
                                isMe={subscriber.id === auth.user.id}
                            />
                        ))}
                    </ul>
                )}
            </div>

            <div className="space-y-4">
                <Heading
                    variant="small"
                    title="System subscribers"
                    description="Systems whose people hear about this system's events"
                />
                <SystemList
                    systems={subscribers}
                    empty="No system is subscribed to this one."
                />
            </div>

            <div className="space-y-4">
                <Heading
                    variant="small"
                    title="Systems it is subscribed to"
                    description="Systems whose events this system's people hear about"
                />
                <SystemList
                    systems={subscribedTo}
                    empty="Not subscribed to any system."
                    action={
                        canManage
                            ? (target) => (
                                  <Form
                                      {...SystemSubscriptionController.destroy.form(
                                          { system, target },
                                      )}
                                      options={{ preserveScroll: true }}
                                      onBefore={() =>
                                          confirm(
                                              `Unsubscribe ${system.name} from ${target.name}?`,
                                          )
                                      }
                                  >
                                      {({ processing }) => (
                                          <Button
                                              variant="outline"
                                              size="sm"
                                              disabled={processing}
                                              data-test="remove-subscription-button"
                                          >
                                              Remove
                                          </Button>
                                      )}
                                  </Form>
                              )
                            : undefined
                    }
                />
                <InputError message={error} />
                {canManage && subscribableSystems.length > 0 && (
                    <SubscribeSystemForm
                        system={system}
                        options={subscribableSystems}
                    />
                )}
            </div>
        </section>
    );
}

function SystemList({
    systems,
    empty,
    action,
}: {
    systems: SystemReference[];
    empty: string;
    action?: (system: SystemReference) => React.ReactNode;
}) {
    if (systems.length === 0) {
        return <p className="text-sm text-muted-foreground">{empty}</p>;
    }

    return (
        <ul className="divide-y overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            {systems.map((other) => (
                <li
                    key={other.id}
                    className="flex items-center justify-between gap-4 p-4"
                >
                    <Link
                        href={show(other.id)}
                        className="truncate font-medium hover:underline"
                    >
                        {other.name}
                    </Link>
                    {action?.(other)}
                </li>
            ))}
        </ul>
    );
}

function SubscribeSystemForm({
    system,
    options,
}: {
    system: System;
    options: SystemReference[];
}) {
    const [target, setTarget] = useState('');
    const [processing, setProcessing] = useState(false);

    const submit = (event: React.FormEvent) => {
        event.preventDefault();

        if (!target) {
            return;
        }

        router.post(
            SystemSubscriptionController.store.url({
                system: system.id,
                target: Number(target),
            }),
            {},
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: () => setTarget(''),
            },
        );
    };

    return (
        <form onSubmit={submit} className="space-y-2">
            <Label htmlFor="subscribe-system">Subscribe to a system</Label>
            <div className="flex gap-2">
                <Select value={target} onValueChange={setTarget}>
                    <SelectTrigger
                        id="subscribe-system"
                        className="flex-1"
                        data-test="subscribe-system-select"
                    >
                        <SelectValue placeholder="Choose a system" />
                    </SelectTrigger>
                    <SelectContent>
                        {options.map((option) => (
                            <SelectItem
                                key={option.id}
                                value={String(option.id)}
                            >
                                {option.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
                <Button
                    disabled={processing || !target}
                    data-test="subscribe-system-button"
                >
                    Subscribe
                </Button>
            </div>
        </form>
    );
}
