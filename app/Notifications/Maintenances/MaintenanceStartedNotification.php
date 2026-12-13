<?php

namespace App\Notifications\Maintenances;

class MaintenanceStartedNotification extends MaintenanceNotification
{
    protected function subject(): string
    {
        return __('Maintenance started: :title', ['title' => $this->maintenance->title]);
    }

    protected function happened(): string
    {
        return __('The maintenance on :system started', ['system' => $this->system()->name]);
    }
}
