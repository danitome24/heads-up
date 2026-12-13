<?php

namespace App\Events\Incidents;

use App\Models\IncidentUpdate;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A member added an update to an open incident.
 *
 * An event in the domain sense (see docs/glossary.md): its audience is notified (#16).
 */
class IncidentUpdateAdded implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public readonly CarbonImmutable $occurredAt;

    public function __construct(public readonly IncidentUpdate $update)
    {
        $this->occurredAt = CarbonImmutable::now();
    }
}
