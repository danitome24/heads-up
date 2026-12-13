<?php

namespace App\Notifications\Incidents;

class IncidentResolvedNotification extends IncidentNotification
{
    protected function subject(): string
    {
        return __('Incident resolved: :title', ['title' => $this->incident->title]);
    }

    protected function happened(): string
    {
        return __('The incident on :system was resolved', ['system' => $this->system()->name]);
    }

    protected function details(): array
    {
        $closingMessage = $this->incident->closing_message;

        return $closingMessage === null || $closingMessage === ''
            ? []
            : [__('Closing message: :message', ['message' => $closingMessage])];
    }
}
