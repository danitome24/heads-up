<?php

namespace App\Actions\Maintenances;

use App\Enums\MaintenanceStatus;
use App\Events\Maintenances\MaintenancePublished;
use App\Models\Maintenance;
use App\Models\System;
use Carbon\CarbonInterface;

class PublishMaintenance
{
    /**
     * Publish a maintenance on the system. It starts as scheduled.
     *
     * @param  array{title: string, description: string, scheduled_start: CarbonInterface, estimated_end: CarbonInterface}  $attributes
     */
    public function handle(System $system, array $attributes): Maintenance
    {
        /** @var Maintenance $maintenance */
        $maintenance = $system->maintenances()->create([
            ...$attributes,
            'status' => MaintenanceStatus::Scheduled,
        ]);

        MaintenancePublished::dispatch($maintenance);

        return $maintenance;
    }
}
