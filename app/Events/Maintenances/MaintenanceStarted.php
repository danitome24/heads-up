<?php

namespace App\Events\Maintenances;

use App\Models\Maintenance;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * The scheduler moved a maintenance to in progress at its scheduled start.
 *
 * An event in the domain sense (see docs/glossary.md): its audience is notified (#16).
 */
class MaintenanceStarted implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public readonly CarbonImmutable $occurredAt;

    public function __construct(public readonly Maintenance $maintenance)
    {
        $this->occurredAt = CarbonImmutable::now();
    }
}
