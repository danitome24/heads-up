<?php

namespace App\Actions\Subscriptions;

use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscribeUser
{
    /**
     * Subscribe the user to the system. Subscribing again changes nothing.
     *
     * @throws ValidationException when the user is a member of the system
     */
    public function handle(System $system, User $user): void
    {
        DB::transaction(function () use ($system, $user): void {
            // Lock the system so becoming a member and subscribing cannot interleave (member or subscriber, never both).
            System::query()->whereKey($system->getKey())->lockForUpdate()->firstOrFail();

            if ($system->hasMember($user)) {
                throw ValidationException::withMessages([
                    'subscription' => __('Members are already notified about this system.'),
                ]);
            }

            // insertOrIgnore, not a read-then-insert: two concurrent subscribes must not hit the unique index.
            DB::table('subscriptions')->insertOrIgnore([
                'system_id' => $system->getKey(),
                'subscriber_user_id' => $user->getKey(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
}
