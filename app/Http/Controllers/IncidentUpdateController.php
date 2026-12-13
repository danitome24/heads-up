<?php

namespace App\Http\Controllers;

use App\Actions\Incidents\AddIncidentUpdate;
use App\Http\Requests\Incidents\StoreIncidentUpdateRequest;
use App\Models\Incident;
use App\Models\System;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class IncidentUpdateController extends Controller
{
    /**
     * Add a progress update to an open incident.
     */
    public function store(StoreIncidentUpdateRequest $request, System $system, Incident $incident, AddIncidentUpdate $addIncidentUpdate): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $addIncidentUpdate->handle($incident, $user, $request->string('message')->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Update added.')]);

        return to_route('systems.show', $system);
    }
}
