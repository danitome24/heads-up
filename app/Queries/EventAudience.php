<?php

namespace App\Queries;

use App\Models\System;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/**
 * Who needs to know about an event on a system: the members and user subscribers of the
 * system and of every system directly subscribed to it. One hop only, each user once.
 *
 * Calculated from the members and subscriptions as they are now; never stored. Call it when
 * each event is notified. See docs/specs/who-needs-to-know.md and ADR 0002.
 */
class EventAudience
{
    /**
     * @return Collection<int, User>
     */
    public function get(System $system): Collection
    {
        $reached = fn (Builder $query) => $query->where(
            fn (Builder $query) => $query
                ->where('systems.id', $system->getKey())
                ->orWhereIn('systems.id', $this->directSystemSubscribers($system)),
        );

        // whereHas compiles to EXISTS, so a user reached for several reasons is returned once.
        return User::query()
            ->where(fn (Builder $query) => $query
                ->whereHas('systems', $reached)
                ->orWhereHas('subscriptions', $reached))
            ->orderBy('id')
            ->get();
    }

    /**
     * The ids of the systems subscribed directly to the given one.
     */
    private function directSystemSubscribers(System $system): QueryBuilder
    {
        return DB::table('subscriptions')
            ->select('subscriber_system_id')
            ->where('system_id', $system->getKey())
            ->whereNotNull('subscriber_system_id');
    }
}
