<?php

namespace App\Actions\Members;

use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddMember
{
    /**
     * Add the user to the system's members. Adding an existing member changes nothing.
     * A user is a member or a subscriber of a system, never both: their subscription to it is removed.
     */
    public function handle(System $system, User $user): void
    {
        DB::transaction(function () use ($system, $user): void {
            // Lock the system so subscribing and becoming a member cannot interleave.
            System::query()->whereKey($system->getKey())->lockForUpdate()->first();

            // insertOrIgnore, not a read-then-insert: two concurrent adds must not hit the unique index.
            DB::table('system_members')->insertOrIgnore([
                'system_id' => $system->getKey(),
                'user_id' => $user->getKey(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $system->userSubscribers()->detach($user);
        });
    }
}
