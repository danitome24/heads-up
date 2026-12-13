<?php

namespace App\Actions\Maintenances;

use App\Enums\MaintenanceStatus;
use App\Events\Maintenances\MaintenanceCancelled;
use App\Models\Maintenance;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelMaintenance
{
    use LocksMaintenance;

    /**
     * Cancel a scheduled maintenance.
     *
     * @throws ValidationException when it is no longer scheduled
     */
    public function handle(Maintenance $maintenance): Maintenance
    {
        return DB::transaction(function () use ($maintenance): Maintenance {
            $locked = $this->lockInStatus(
                $maintenance,
                [MaintenanceStatus::Scheduled],
                __('Only a scheduled maintenance can be cancelled.'),
            );

            $locked->update(['status' => MaintenanceStatus::Cancelled, 'cancelled_at' => now()]);

            MaintenanceCancelled::dispatch($locked);

            return $locked;
        });
    }
}
