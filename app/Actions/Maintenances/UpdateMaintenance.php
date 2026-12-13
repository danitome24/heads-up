<?php

namespace App\Actions\Maintenances;

use App\Enums\MaintenanceStatus;
use App\Events\Maintenances\MaintenanceUpdated;
use App\Models\Maintenance;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateMaintenance
{
    use LocksMaintenance;

    /**
     * Update the maintenance. Nothing happens, and no event is raised, when nothing changed.
     *
     * @param  array{title?: string, description?: string, scheduled_start?: CarbonInterface, estimated_end?: CarbonInterface}  $attributes
     *
     * @throws ValidationException when the maintenance is history, or a field can no longer change
     */
    public function handle(Maintenance $maintenance, array $attributes): Maintenance
    {
        return DB::transaction(function () use ($maintenance, $attributes): Maintenance {
            $locked = $this->lockInStatus(
                $maintenance,
                [MaintenanceStatus::Scheduled, MaintenanceStatus::InProgress],
                __('This maintenance is history and can no longer be changed.'),
            );

            // While scheduled everything can change; while in progress, only the description and estimated end.
            $editable = $locked->status === MaintenanceStatus::InProgress
                ? ['description', 'estimated_end']
                : ['title', 'description', 'scheduled_start', 'estimated_end'];

            if (array_diff(array_keys($attributes), $editable) !== []) {
                throw ValidationException::withMessages([
                    'maintenance' => __('This maintenance has started: only its description and estimated end can change.'),
                ]);
            }

            $locked->fill($attributes);

            if ($locked->estimated_end->lessThanOrEqualTo($locked->scheduled_start)) {
                throw ValidationException::withMessages([
                    'estimated_end' => __('The estimated end must be after the scheduled start.'),
                ]);
            }

            $changed = array_keys($locked->getDirty());

            if ($changed !== []) {
                $locked->save();

                MaintenanceUpdated::dispatch($locked, $changed);
            }

            return $locked;
        });
    }
}
