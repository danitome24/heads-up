<?php

namespace App\Actions\Users;

use App\Models\System;
use App\Models\User;
use App\Queries\SystemsWithSoleMember;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeleteAccount
{
    public function __construct(private SystemsWithSoleMember $systemsWithSoleMember) {}

    /**
     * Delete the user. A system always keeps at least one member, so its only member cannot leave this way.
     *
     * @throws ValidationException when the user is the only member of a system
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            // Lock the user's systems, as RemoveMember does, so a member leaving at the same time
            // cannot leave a system without members.
            System::query()
                ->whereHas('members', fn ($query) => $query->whereKey($user->getKey()))
                ->lockForUpdate()
                ->get(['id']);

            $systems = $this->systemsWithSoleMember->get($user);

            if ($systems->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'account' => __(
                        'You are the only member of :systems. Add another member or remove the system first.',
                        ['systems' => $systems->pluck('name')->join(', ', ' and ')],
                    ),
                ]);
            }

            $user->delete();
        });
    }
}
