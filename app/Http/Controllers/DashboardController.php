<?php

namespace App\Http\Controllers;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\System;
use App\Models\User;
use App\Queries\UpcomingMaintenances;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * The status of every system, the user's own systems, open incidents and upcoming maintenances.
     */
    public function __invoke(Request $request, UpcomingMaintenances $upcomingMaintenances): Response
    {
        /** @var User $user */
        $user = $request->user();
        $isUser = fn ($query) => $query->whereKey($user->getKey());

        return Inertia::render('dashboard', [
            'systems' => System::query()
                ->withStatus()
                ->withExists(['members as is_member' => $isUser])
                ->withExists(['userSubscribers as is_subscribed' => $isUser])
                ->orderBy('name')
                ->get(['id', 'name', 'description'])
                ->map(fn (System $system) => [
                    ...$system->toStatusArray(),
                    'is_member' => (bool) $system->getAttribute('is_member'),
                    'is_subscribed' => (bool) $system->getAttribute('is_subscribed'),
                ]),
            'openIncidents' => Incident::query()
                ->where('status', IncidentStatus::Open)
                ->with('system:id,name')
                ->latest()
                ->latest('id')
                ->get(['id', 'system_id', 'title', 'created_at'])
                ->map(fn (Incident $incident) => [
                    'id' => $incident->id,
                    'title' => $incident->title,
                    'created_at' => $incident->created_at?->toIso8601String(),
                    'system' => ['id' => $incident->system->id, 'name' => $incident->system->name],
                ]),
            'upcomingMaintenances' => $upcomingMaintenances->get(),
        ]);
    }
}
