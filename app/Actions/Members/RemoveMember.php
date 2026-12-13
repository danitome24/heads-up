<?php

namespace App\Actions\Members;

use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RemoveMember
{
    /**
     * Remove the user from the system's members. A system always keeps at least one member.
     *
     * @throws ValidationException when the user is the system's last member
     */
    public function handle(System $system, User $member): void
    {
        DB::transaction(function () use ($system, $member): void {
            // Lock the system so two members leaving at once cannot both pass the check.
            System::query()->whereKey($system->getKey())->lockForUpdate()->first();

            if ($system->members()->count() <= 1) {
                throw ValidationException::withMessages([
                    'member' => __('A system needs at least one member. Add another member or remove the system first.'),
                ]);
            }

            $system->members()->detach($member);
        });
    }
}
