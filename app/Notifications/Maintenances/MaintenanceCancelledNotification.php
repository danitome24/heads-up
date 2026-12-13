<?php

namespace App\Notifications\Maintenances;

class MaintenanceCancelledNotification extends MaintenanceNotification
{
    protected function subject(): string
    {
        return __('Maintenance cancelled: :title', ['title' => $this->maintenance->title]);
    }

    protected function happened(): string
    {
        return __('The maintenance on :system was cancelled', ['system' => $this->system()->name]);
    }
}
