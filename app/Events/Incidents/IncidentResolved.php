<?php

namespace App\Events\Incidents;

use App\Models\Incident;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A member resolved an incident, optionally with a closing message.
 *
 * An event in the domain sense (see docs/glossary.md): its audience is notified (#16).
 */
class IncidentResolved implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public readonly CarbonImmutable $occurredAt;

    public function __construct(public readonly Incident $incident)
    {
        $this->occurredAt = CarbonImmutable::now();
    }
}
