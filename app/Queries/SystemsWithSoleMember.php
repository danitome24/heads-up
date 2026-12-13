<?php

namespace App\Queries;

use App\Models\System;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class SystemsWithSoleMember
{
    /**
     * The systems whose only member is the given user.
     *
     * @return Collection<int, System>
     */
    public function get(User $user): Collection
    {
        return System::query()
            ->whereHas('members', fn ($query) => $query->whereKey($user->getKey()))
            ->has('members', '=', 1)
            ->orderBy('name')
            ->get(['id', 'name']);
    }
}
