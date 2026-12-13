<?php

namespace App\Http\Controllers;

use App\Models\System;
use App\Queries\UpcomingMaintenances;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StatusPageController extends Controller
{
    /**
     * The public status page: every system and its status. Only logged-in users also see upcoming maintenances.
     */
    public function __invoke(Request $request, UpcomingMaintenances $upcomingMaintenances): Response
    {
        return Inertia::render('status-page', [
            'systems' => System::query()
                ->withStatus()
                ->orderBy('name')
                ->get(['id', 'name', 'description'])
                ->map(fn (System $system) => $system->toStatusArray()),
            'upcomingMaintenances' => $request->user() === null ? null : $upcomingMaintenances->get(),
        ]);
    }
}
