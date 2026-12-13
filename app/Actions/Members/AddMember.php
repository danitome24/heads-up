<?php

namespace App\Actions\Members;

use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddMember
{
    /**
     * Add the user to the system's members. Adding an existing member changes nothing.
     */
    public function handle(System $system, User $user): void
    {
        // insertOrIgnore, not a read-then-insert: two concurrent adds must not hit the unique index.
        DB::table('system_members')->insertOrIgnore([
            'system_id' => $system->getKey(),
            'user_id' => $user->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
