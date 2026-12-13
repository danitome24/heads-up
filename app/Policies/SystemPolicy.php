<?php

namespace App\Policies;

use App\Models\System;
use App\Models\User;

/**
 * Only a system's members can act on it (ADR 0003). Any logged-in user can list and see systems.
 */
class SystemPolicy
{
    /**
     * Whether the user can edit the system's name and description.
     */
    public function update(User $user, System $system): bool
    {
        return $system->hasMember($user);
    }

    /**
     * Whether the user can remove the system.
     */
    public function delete(User $user, System $system): bool
    {
        return $system->hasMember($user);
    }

    /**
     * Whether the user can add and remove the system's members.
     */
    public function manageMembers(User $user, System $system): bool
    {
        return $system->hasMember($user);
    }

    /**
     * Whether the user can manage the systems this system is subscribed to.
     */
    public function manageSubscriptions(User $user, System $system): bool
    {
        return $system->hasMember($user);
    }
}
