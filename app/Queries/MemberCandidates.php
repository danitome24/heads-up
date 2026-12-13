<?php

namespace App\Queries;

use App\Models\System;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class MemberCandidates
{
    /**
     * Registered users who are not members of the system and whose email starts with the term.
     * Prefix-only on email, so a member must already know how an address begins.
     *
     * @return Collection<int, User>
     */
    public function get(System $system, string $term, int $limit = 5): Collection
    {
        $like = Str::of($term)->lower()->replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_']).'%';

        return User::query()
            ->whereDoesntHave('systems', fn ($query) => $query->whereKey($system->getKey()))
            ->where('email', 'ilike', $like)
            ->orderBy('email')
            ->limit($limit)
            ->get(['id', 'name', 'email']);
    }
}
