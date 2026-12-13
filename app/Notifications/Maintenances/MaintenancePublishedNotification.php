<?php

namespace App\Notifications\Maintenances;

class MaintenancePublishedNotification extends MaintenanceNotification
{
    protected function subject(): string
    {
        return __('Maintenance published: :title', ['title' => $this->maintenance->title]);
    }

    protected function happened(): string
    {
        return __('A maintenance was published on :system', ['system' => $this->system()->name]);
    }
}
