<?php

namespace App\Actions\Maintenances;

use App\Enums\MaintenanceStatus;
use App\Events\Maintenances\MaintenanceStarted;
use App\Models\Maintenance;
use Illuminate\Support\Facades\DB;

class StartDueMaintenances
{
    /**
     * Move every scheduled maintenance whose scheduled start has passed to in progress. Any start
     * missed while the scheduler was down is caught up here.
     *
     * @return int how many maintenances started
     */
    public function handle(): int
    {
        $started = 0;

        $dueIds = Maintenance::query()
            ->where('status', MaintenanceStatus::Scheduled)
            ->where('scheduled_start', '<=', now())
            ->orderBy('scheduled_start')
            ->pluck('id');

        foreach ($dueIds as $id) {
            $started += DB::transaction(function () use ($id): int {
                $maintenance = Maintenance::query()->whereKey($id)->lockForUpdate()->first();

                // Cancelled, rescheduled or removed since it was listed.
                if ($maintenance === null
                    || $maintenance->status !== MaintenanceStatus::Scheduled
                    || $maintenance->scheduled_start->isFuture()) {
                    return 0;
                }

                $maintenance->update(['status' => MaintenanceStatus::InProgress, 'started_at' => now()]);

                MaintenanceStarted::dispatch($maintenance);

                return 1;
            });
        }

        return $started;
    }
}
