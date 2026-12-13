<?php

namespace App\Notifications\Incidents;

use App\Models\IncidentUpdate;
use App\Queries\AudienceReason;
use Carbon\CarbonInterface;

class IncidentUpdateAddedNotification extends IncidentNotification
{
    public function __construct(
        public readonly IncidentUpdate $update,
        AudienceReason $reason,
        CarbonInterface $occurredAt,
    ) {
        parent::__construct($update->incident, $reason, $occurredAt);
    }

    protected function subject(): string
    {
        return __('Incident update: :title', ['title' => $this->incident->title]);
    }

    protected function happened(): string
    {
        return __('The incident on :system has a new update', ['system' => $this->system()->name]);
    }

    protected function details(): array
    {
        return [$this->update->message];
    }
}
