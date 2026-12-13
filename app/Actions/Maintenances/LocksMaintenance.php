<?php

namespace App\Actions\Maintenances;

use App\Enums\MaintenanceStatus;
use App\Models\Maintenance;
use Illuminate\Validation\ValidationException;

trait LocksMaintenance
{
    /**
     * Re-read the maintenance with a row lock (inside a transaction) and refuse the change unless
     * it is still in one of the given statuses, so members and the scheduler never race.
     *
     * @param  list<MaintenanceStatus>  $statuses
     *
     * @throws ValidationException
     */
    private function lockInStatus(Maintenance $maintenance, array $statuses, string $message): Maintenance
    {
        /** @var Maintenance $locked */
        $locked = Maintenance::query()->whereKey($maintenance->getKey())->lockForUpdate()->firstOrFail();

        if (! in_array($locked->status, $statuses, true)) {
            throw ValidationException::withMessages(['maintenance' => $message]);
        }

        return $locked;
    }
}
