<?php

namespace App\Actions\Maintenances;

use App\Enums\MaintenanceStatus;
use App\Events\Maintenances\MaintenanceCompleted;
use App\Models\Maintenance;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompleteMaintenance
{
    use LocksMaintenance;

    /**
     * Mark an in-progress maintenance completed, before or after its estimated end.
     *
     * @throws ValidationException when it is not in progress
     */
    public function handle(Maintenance $maintenance): Maintenance
    {
        return DB::transaction(function () use ($maintenance): Maintenance {
            $locked = $this->lockInStatus(
                $maintenance,
                [MaintenanceStatus::InProgress],
                __('Only a maintenance in progress can be completed.'),
            );

            $locked->update(['status' => MaintenanceStatus::Completed, 'completed_at' => now()]);

            MaintenanceCompleted::dispatch($locked);

            return $locked;
        });
    }
}
