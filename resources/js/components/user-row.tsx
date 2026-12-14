import type { ReactNode } from 'react';
import type { Member } from '@/types';

/** One person in a list: name, "(you)" for the logged-in user, email, and an optional action. */
export default function UserRow({
    user,
    isMe,
    action,
}: {
    user: Member;
    isMe: boolean;
    action?: ReactNode;
}) {
    return (
        <li className="flex items-center justify-between gap-4 p-4">
            <div className="min-w-0">
                <p className="font-medium">
                    {user.name}
                    {isMe && (
                        <span className="text-muted-foreground"> (you)</span>
                    )}
                </p>
                <p className="truncate text-sm text-muted-foreground">
                    {user.email}
                </p>
            </div>
            {action}
        </li>
    );
}
