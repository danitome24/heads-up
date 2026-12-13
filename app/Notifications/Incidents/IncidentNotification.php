<?php

namespace App\Notifications\Incidents;

use App\Models\Incident;
use App\Models\System;
use App\Notifications\EventNotification;
use App\Queries\AudienceReason;
use Carbon\CarbonInterface;

/**
 * An email about an event on an incident.
 */
abstract class IncidentNotification extends EventNotification
{
    public function __construct(
        public readonly Incident $incident,
        AudienceReason $reason,
        CarbonInterface $occurredAt,
    ) {
        parent::__construct($reason, $occurredAt);
    }

    protected function system(): System
    {
        return $this->incident->system;
    }

    protected function title(): string
    {
        return $this->incident->title;
    }

    protected function actionText(): string
    {
        return __('View the incident');
    }

    protected function url(): string
    {
        return route('systems.incidents.show', [$this->incident->system_id, $this->incident]);
    }
}
