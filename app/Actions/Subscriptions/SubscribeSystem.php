<?php

namespace App\Actions\Subscriptions;

use App\Models\System;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscribeSystem
{
    /**
     * Subscribe the subscriber system to the system. Subscribing again changes nothing.
     *
     * @throws ValidationException when a system would subscribe to itself
     */
    public function handle(System $subscriber, System $system): void
    {
        if ($subscriber->is($system)) {
            throw ValidationException::withMessages([
                'system' => __('A system cannot subscribe to itself.'),
            ]);
        }

        DB::table('subscriptions')->insertOrIgnore([
            'system_id' => $system->getKey(),
            'subscriber_system_id' => $subscriber->getKey(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
