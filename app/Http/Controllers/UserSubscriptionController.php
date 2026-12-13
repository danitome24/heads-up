<?php

namespace App\Http\Controllers;

use App\Actions\Subscriptions\SubscribeUser;
use App\Models\System;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * A user manages only their own subscriptions: every action is on the logged-in user.
 */
class UserSubscriptionController extends Controller
{
    /**
     * Subscribe the logged-in user to the system.
     */
    public function store(Request $request, System $system, SubscribeUser $subscribeUser): RedirectResponse
    {
        $subscribeUser->handle($system, $this->user($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You are subscribed to :system.', ['system' => $system->name])]);

        return to_route('systems.show', $system);
    }

    /**
     * Unsubscribe the logged-in user from the system. Unsubscribing when not subscribed changes nothing.
     */
    public function destroy(Request $request, System $system): RedirectResponse
    {
        $system->userSubscribers()->detach($this->user($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You unsubscribed from :system.', ['system' => $system->name])]);

        return to_route('systems.show', $system);
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
