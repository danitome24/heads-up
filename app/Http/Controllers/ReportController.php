<?php

namespace App\Http\Controllers;

use App\Models\System;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    /**
     * Start publishing an incident or a maintenance on one of the systems the user is a member of.
     */
    public function __invoke(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $type = $request->query('type');
        $systemId = $request->integer('system');

        $systems = System::query()
            ->whereHas('members', fn ($query) => $query->whereKey($user->getKey()))
            ->with('openIncident:id,system_id')
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('report', [
            'systems' => $systems->map(fn (System $system) => [
                'id' => $system->id,
                'name' => $system->name,
                'open_incident_id' => $system->openIncident?->id,
            ])->values(),
            'type' => in_array($type, ['incident', 'maintenance'], true) ? $type : null,
            'selectedSystemId' => $systems->contains('id', $systemId) ? $systemId : null,
        ]);
    }
}
