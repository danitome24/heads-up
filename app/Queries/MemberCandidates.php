<?php

namespace App\Queries;

use App\Models\System;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class MemberCandidates
{
    /**
     * Registered users who are not members of the system and whose email or name contains the term.
     *
     * @return Collection<int, User>
     */
    public function get(System $system, string $term, int $limit = 5): Collection
    {
        $like = '%'.Str::of($term)->replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_']).'%';

        return User::query()
            ->whereDoesntHave('systems', fn ($query) => $query->whereKey($system->getKey()))
            ->where(fn ($query) => $query
                ->where('email', 'ilike', $like)
                ->orWhere('name', 'ilike', $like))
            ->orderBy('email')
            ->limit($limit)
            ->get(['id', 'name', 'email']);
    }
}
