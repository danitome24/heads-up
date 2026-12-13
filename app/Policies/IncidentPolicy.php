<?php

namespace App\Policies;

use App\Models\Incident;
use App\Models\System;
use App\Models\User;

/**
 * Only a system's members act on its incidents (ADR 0003). Any logged-in user can read them.
 */
class IncidentPolicy
{
    /**
     * Whether the user can publish an incident on the system.
     */
    public function create(User $user, System $system): bool
    {
        return $system->hasMember($user);
    }

    /**
     * Whether the user can add updates to the incident and resolve it.
     */
    public function update(User $user, Incident $incident): bool
    {
        return $incident->system->hasMember($user);
    }
}
