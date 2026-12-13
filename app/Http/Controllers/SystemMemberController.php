<?php

namespace App\Http\Controllers;

use App\Actions\Members\AddMember;
use App\Actions\Members\RemoveMember;
use App\Http\Requests\Systems\DestroySystemMemberRequest;
use App\Http\Requests\Systems\StoreSystemMemberRequest;
use App\Models\System;
use App\Models\User;
use App\Queries\MemberCandidates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class SystemMemberController extends Controller
{
    /**
     * Suggest registered users to add while a member types the start of an email: at least 2 characters, at most 5 results.
     */
    public function candidates(Request $request, System $system, MemberCandidates $candidates): JsonResponse
    {
        Gate::authorize('manageMembers', $system);

        $term = trim($request->string('q')->toString());

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        return response()->json(
            $candidates->get($system, $term)->map(fn (User $user) => $user->only(['id', 'name', 'email'])),
        );
    }

    /**
     * Add a registered user, found by email, as a member of the system.
     */
    public function store(StoreSystemMemberRequest $request, System $system, AddMember $addMember): RedirectResponse
    {
        $user = User::query()->whereRaw('lower(email) = ?', [$request->string('email')->toString()])->firstOrFail();

        $addMember->handle($system, $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name is a member.', ['name' => $user->name])]);

        return to_route('systems.show', $system);
    }

    /**
     * Remove a member from the system. Removing yourself is leaving it.
     */
    public function destroy(DestroySystemMemberRequest $request, System $system, User $member, RemoveMember $removeMember): RedirectResponse
    {
        abort_unless($system->hasMember($member), 404);

        $removeMember->handle($system, $member);

        if ($member->is($request->user())) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('You left :system.', ['system' => $system->name])]);

            return to_route('systems.index');
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was removed.', ['name' => $member->name])]);

        return to_route('systems.show', $system);
    }
}
