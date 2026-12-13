<?php

namespace App\Http\Controllers;

use App\Actions\Maintenances\CancelMaintenance;
use App\Actions\Maintenances\CompleteMaintenance;
use App\Actions\Maintenances\PublishMaintenance;
use App\Actions\Maintenances\UpdateMaintenance;
use App\Http\Requests\Maintenances\StoreMaintenanceRequest;
use App\Http\Requests\Maintenances\UpdateMaintenanceRequest;
use App\Models\Maintenance;
use App\Models\System;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceController extends Controller
{
    /**
     * Show the form to publish a maintenance on the system.
     */
    public function create(System $system): Response
    {
        Gate::authorize('create', [Maintenance::class, $system]);

        return Inertia::render('maintenances/create', [
            'system' => $system->only(['id', 'name']),
        ]);
    }

    /**
     * Publish a maintenance on the system. It starts as scheduled.
     */
    public function store(StoreMaintenanceRequest $request, System $system, PublishMaintenance $publish): RedirectResponse
    {
        $maintenance = $publish->handle($system, $request->maintenanceAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Maintenance scheduled.')]);

        return to_route('systems.maintenances.show', [$system, $maintenance]);
    }

    /**
     * Show a maintenance and what the user can do with it.
     */
    public function show(Request $request, System $system, Maintenance $maintenance): Response
    {
        $gate = Gate::forUser($this->user($request));

        return Inertia::render('maintenances/show', [
            'system' => $system->only(['id', 'name']),
            'maintenance' => self::present($maintenance),
            'can' => [
                'update' => $gate->allows('update', $maintenance),
                'cancel' => $gate->allows('cancel', $maintenance),
                'complete' => $gate->allows('complete', $maintenance),
            ],
        ]);
    }

    /**
     * Show the form to edit a scheduled or in-progress maintenance.
     */
    public function edit(System $system, Maintenance $maintenance): Response
    {
        Gate::authorize('update', $maintenance);

        return Inertia::render('maintenances/edit', [
            'system' => $system->only(['id', 'name']),
            'maintenance' => self::present($maintenance),
        ]);
    }

    /**
     * Update a maintenance: everything while scheduled, description and estimated end while in progress.
     */
    public function update(UpdateMaintenanceRequest $request, System $system, Maintenance $maintenance, UpdateMaintenance $update): RedirectResponse
    {
        $update->handle($maintenance, $request->maintenanceAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Maintenance updated.')]);

        return to_route('systems.maintenances.show', [$system, $maintenance]);
    }

    /**
     * Cancel a scheduled maintenance.
     */
    public function cancel(System $system, Maintenance $maintenance, CancelMaintenance $cancel): RedirectResponse
    {
        Gate::authorize('cancel', $maintenance);

        $cancel->handle($maintenance);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Maintenance cancelled.')]);

        return to_route('systems.maintenances.show', [$system, $maintenance]);
    }

    /**
     * Mark an in-progress maintenance completed.
     */
    public function complete(System $system, Maintenance $maintenance, CompleteMaintenance $complete): RedirectResponse
    {
        Gate::authorize('complete', $maintenance);

        $complete->handle($maintenance);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Maintenance completed.')]);

        return to_route('systems.maintenances.show', [$system, $maintenance]);
    }

    /**
     * The maintenance as the frontend sees it, with ISO 8601 dates.
     *
     * @return array<string, mixed>
     */
    public static function present(Maintenance $maintenance): array
    {
        return [
            'id' => $maintenance->id,
            'title' => $maintenance->title,
            'description' => $maintenance->description,
            'status' => $maintenance->status->value,
            'scheduled_start' => $maintenance->scheduled_start->toIso8601String(),
            'estimated_end' => $maintenance->estimated_end->toIso8601String(),
            'started_at' => $maintenance->started_at?->toIso8601String(),
            'completed_at' => $maintenance->completed_at?->toIso8601String(),
            'cancelled_at' => $maintenance->cancelled_at?->toIso8601String(),
        ];
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
