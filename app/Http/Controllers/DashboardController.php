<?php

namespace App\Http\Controllers;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\System;
use App\Models\User;
use App\Queries\UpcomingMaintenances;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * What is happening now and what is coming up: open incidents, ongoing and scheduled maintenances, and every system's status.
     */
    public function __invoke(Request $request, UpcomingMaintenances $upcomingMaintenances): Response
    {
        /** @var User $user */
        $user = $request->user();
        $isUser = fn ($query) => $query->whereKey($user->getKey());

        $systems = System::query()
            ->withStatus()
            ->withExists(['members as is_member' => $isUser])
            ->withExists(['userSubscribers as is_subscribed' => $isUser])
            ->orderBy('name')
            ->get(['id', 'name', 'description']);
        $memberOf = $systems->filter(fn (System $system) => (bool) $system->getAttribute('is_member'))->pluck('id');

        return Inertia::render('dashboard', [
            'systems' => $systems->map(fn (System $system) => [
                ...$system->toStatusArray(),
                'is_member' => (bool) $system->getAttribute('is_member'),
                'is_subscribed' => (bool) $system->getAttribute('is_subscribed'),
            ])->values(),
            'openIncidents' => Incident::query()
                ->where('status', IncidentStatus::Open)
                ->with(['system:id,name', 'updates'])
                ->latest()
                ->latest('id')
                ->get()
                ->map(function (Incident $incident) use ($memberOf) {
                    /** @var IncidentUpdate|null $latest */
                    $latest = $incident->updates->last();

                    return [
                        'id' => $incident->id,
                        'title' => $incident->title,
                        'description' => $incident->description,
                        'created_at' => $incident->created_at?->toIso8601String(),
                        'updates_count' => $incident->updates->count(),
                        'latest_update' => $latest === null ? null : [
                            'message' => $latest->message,
                            'created_at' => $latest->created_at?->toIso8601String(),
                        ],
                        'can_manage' => $memberOf->contains($incident->system_id),
                        'system' => ['id' => $incident->system->id, 'name' => $incident->system->name],
                    ];
                }),
            'maintenances' => $upcomingMaintenances->get(),
        ]);
    }
}
