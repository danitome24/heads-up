<?php

namespace App\Http\Controllers;

use App\Actions\Subscriptions\SubscribeSystem;
use App\Models\System;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * The systems a system is subscribed to are managed by the subscribing system's members.
 */
class SystemSubscriptionController extends Controller
{
    /**
     * Subscribe the system to the target system. Subscribing again changes nothing.
     */
    public function store(System $system, System $target, SubscribeSystem $subscribeSystem): RedirectResponse
    {
        Gate::authorize('manageSubscriptions', $system);

        $subscribeSystem->handle($system, $target);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':system is subscribed to :target.', ['system' => $system->name, 'target' => $target->name])]);

        return to_route('systems.show', $system);
    }

    /**
     * Remove the system's subscription to the target system. Removing a missing subscription changes nothing.
     */
    public function destroy(System $system, System $target): RedirectResponse
    {
        Gate::authorize('manageSubscriptions', $system);

        $system->subscribedTo()->detach($target);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':system is no longer subscribed to :target.', ['system' => $system->name, 'target' => $target->name])]);

        return to_route('systems.show', $system);
    }
}
