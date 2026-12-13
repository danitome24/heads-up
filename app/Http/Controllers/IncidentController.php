<?php

namespace App\Http\Controllers;

use App\Actions\Incidents\PublishIncident;
use App\Actions\Incidents\ResolveIncident;
use App\Http\Requests\Incidents\ResolveIncidentRequest;
use App\Http\Requests\Incidents\StoreIncidentRequest;
use App\Models\Incident;
use App\Models\System;
use App\Models\User;
use App\Queries\IncidentDetails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class IncidentController extends Controller
{
    /**
     * Show one incident and its timeline. Anyone logged in can read it.
     */
    public function show(Request $request, System $system, Incident $incident, IncidentDetails $details): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('incidents/show', [
            'system' => $system->only(['id', 'name', 'description']),
            'incident' => $details->get($incident),
            'canManage' => Gate::forUser($user)->allows('update', $incident),
        ]);
    }

    /**
     * Publish an incident on the system.
     */
    public function store(StoreIncidentRequest $request, System $system, PublishIncident $publishIncident): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{title: string, description: string} $attributes */
        $attributes = $request->validated();

        $publishIncident->handle($system, $user, $attributes);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Incident published.')]);

        return to_route('systems.show', $system);
    }

    /**
     * Resolve an open incident, with an optional closing message.
     */
    public function resolve(ResolveIncidentRequest $request, System $system, Incident $incident, ResolveIncident $resolveIncident): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $closingMessage = $request->string('closing_message')->trim()->toString();

        $resolveIncident->handle($incident, $user, $closingMessage === '' ? null : $closingMessage);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Incident resolved.')]);

        return to_route('systems.show', $system);
    }
}
