<?php

namespace App\Actions\Members;

use App\Models\System;
use App\Models\User;

class AddMember
{
    /**
     * Add the user to the system's members. Adding an existing member changes nothing.
     */
    public function handle(System $system, User $user): void
    {
        $system->members()->syncWithoutDetaching([$user->getKey()]);
    }
}
