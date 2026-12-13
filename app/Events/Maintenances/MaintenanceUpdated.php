<?php

namespace App\Events\Maintenances;

use App\Models\Maintenance;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A member changed a maintenance's title, description, scheduled start or estimated end.
 *
 * An event in the domain sense (see docs/glossary.md): its audience is notified (#16).
 */
class MaintenanceUpdated implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public readonly CarbonImmutable $occurredAt;

    /**
     * @param  list<string>  $changed  the attributes that changed
     */
    public function __construct(public readonly Maintenance $maintenance, public readonly array $changed)
    {
        $this->occurredAt = CarbonImmutable::now();
    }
}
