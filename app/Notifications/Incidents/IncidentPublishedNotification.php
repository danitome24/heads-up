<?php

namespace App\Notifications\Incidents;

class IncidentPublishedNotification extends IncidentNotification
{
    protected function subject(): string
    {
        return __('Incident: :title', ['title' => $this->incident->title]);
    }

    protected function happened(): string
    {
        return __('An incident was published on :system', ['system' => $this->system()->name]);
    }

    protected function details(): array
    {
        return [$this->incident->description];
    }
}
