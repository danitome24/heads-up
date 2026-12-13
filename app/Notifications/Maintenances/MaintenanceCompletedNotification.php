<?php

namespace App\Notifications\Maintenances;

class MaintenanceCompletedNotification extends MaintenanceNotification
{
    protected function subject(): string
    {
        return __('Maintenance completed: :title', ['title' => $this->maintenance->title]);
    }

    protected function happened(): string
    {
        return __('The maintenance on :system was completed', ['system' => $this->system()->name]);
    }
}
