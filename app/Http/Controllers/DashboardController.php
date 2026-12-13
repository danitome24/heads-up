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
     * The user's own space: the systems they are a member of or subscribed to, and what is going on in them.
     */
    public function __invoke(Request $request, UpcomingMaintenances $upcomingMaintenances): Response
    {
        /** @var User $user */
        $user = $request->user();
        $isUser = fn ($query) => $query->whereKey($user->getKey());

        $memberOf = System::query()->withStatus()->whereHas('members', $isUser)->orderBy('name')->get(['id', 'name', 'description']);
        $subscribedTo = System::query()->withStatus()->whereHas('userSubscribers', $isUser)->orderBy('name')->get(['id', 'name', 'description']);
        /** @var list<int> $systemIds */
        $systemIds = $memberOf->concat($subscribedTo)->pluck('id')->all();

        return Inertia::render('dashboard', [
            'memberSystems' => $memberOf->map(fn (System $system) => $system->toStatusArray()),
            'subscribedSystems' => $subscribedTo->map(fn (System $system) => $system->toStatusArray()),
            'openIncidents' => Incident::query()
                ->where('status', IncidentStatus::Open)
                ->whereIn('system_id', $systemIds)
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
            'upcomingMaintenances' => $upcomingMaintenances->get($systemIds),
        ]);
    }
}
