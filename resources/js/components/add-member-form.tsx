import { Form } from '@inertiajs/react';
import { useEffect, useId, useState } from 'react';
import SystemMemberController from '@/actions/App/Http/Controllers/SystemMemberController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import type { Member, System } from '@/types';

const MIN_CHARS = 2;
const DEBOUNCE_MS = 200;

export default function AddMemberForm({ system }: { system: System }) {
    const listId = useId();
    const [email, setEmail] = useState('');
    const [candidates, setCandidates] = useState<Member[]>([]);
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(-1);

    useEffect(() => {
        const term = email.trim();

        if (term.length < MIN_CHARS) {
            setCandidates([]);

            return;
        }

        const controller = new AbortController();
        const timer = setTimeout(() => {
            fetch(
                SystemMemberController.candidates.url(system, {
                    query: { q: term },
                }),
                {
                    headers: { Accept: 'application/json' },
                    signal: controller.signal,
                },
            )
                .then((response) => (response.ok ? response.json() : []))
                .then((users: Member[]) => {
                    setCandidates(users);
                    setActive(-1);
                })
                .catch(() => {});
        }, DEBOUNCE_MS);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [email, system]);

    const showList = open && candidates.length > 0;

    const choose = (user: Member) => {
        setEmail(user.email);
        setOpen(false);
        setCandidates([]);
    };

    const onKeyDown = (event: React.KeyboardEvent<HTMLInputElement>) => {
        if (!showList) {
            return;
        }

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setActive((i) => (i + 1) % candidates.length);
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActive((i) => (i <= 0 ? candidates.length - 1 : i - 1));
        } else if (event.key === 'Enter' && active >= 0) {
            event.preventDefault();
            choose(candidates[active]);
        } else if (event.key === 'Escape') {
            setOpen(false);
        }
    };

    return (
        <Form
            {...SystemMemberController.store.form(system)}
            options={{ preserveScroll: true }}
            onSuccess={() => setEmail('')}
            className="space-y-2"
        >
            {({ processing, errors }) => (
                <>
                    <Label htmlFor="email">Add a member</Label>
                    <div className="flex gap-2">
                        <div className="relative flex-1">
                            <Input
                                id="email"
                                name="email"
                                type="email"
                                required
                                placeholder="Email of a registered user"
                                autoComplete="off"
                                role="combobox"
                                aria-expanded={showList}
                                aria-controls={listId}
                                aria-autocomplete="list"
                                aria-activedescendant={
                                    active >= 0
                                        ? `${listId}-${candidates[active]?.id}`
                                        : undefined
                                }
                                value={email}
                                onChange={(event) => {
                                    setEmail(event.target.value);
                                    setOpen(true);
                                }}
                                onFocus={() => setOpen(true)}
                                onBlur={() => setOpen(false)}
                                onKeyDown={onKeyDown}
                            />
                            {showList && (
                                <ul
                                    id={listId}
                                    role="listbox"
                                    className="absolute z-10 mt-1 w-full overflow-hidden rounded-md border bg-popover text-popover-foreground shadow-md"
                                >
                                    {candidates.map((user, index) => (
                                        <li
                                            key={user.id}
                                            id={`${listId}-${user.id}`}
                                            role="option"
                                            aria-selected={index === active}
                                            className={cn(
                                                'cursor-pointer px-3 py-2 text-sm',
                                                index === active &&
                                                    'bg-accent text-accent-foreground',
                                            )}
                                            onMouseEnter={() =>
                                                setActive(index)
                                            }
                                            // Keep focus on the input so onBlur doesn't close the list first.
                                            onMouseDown={(event) => {
                                                event.preventDefault();
                                                choose(user);
                                            }}
                                        >
                                            <p className="font-medium">
                                                {user.name}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {user.email}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                        <Button
                            disabled={processing}
                            data-test="add-member-button"
                        >
                            Add
                        </Button>
                    </div>
                    <InputError message={errors.email} />
                </>
            )}
        </Form>
    );
}
