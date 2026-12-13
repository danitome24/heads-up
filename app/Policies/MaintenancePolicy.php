<?php

namespace App\Policies;

use App\Enums\MaintenanceStatus;
use App\Models\Maintenance;
use App\Models\System;
use App\Models\User;

/**
 * Only a system's members act on its maintenances (ADR 0003). Anyone logged in can read them.
 * Completed and cancelled maintenances are read-only history.
 */
class MaintenancePolicy
{
    /**
     * Whether the user can publish a maintenance on the system.
     */
    public function create(User $user, System $system): bool
    {
        return $system->hasMember($user);
    }

    /**
     * Whether the user can edit the maintenance: scheduled or in progress only.
     */
    public function update(User $user, Maintenance $maintenance): bool
    {
        return $maintenance->status->isActive() && $this->isMember($user, $maintenance);
    }

    /**
     * Whether the user can cancel the maintenance: scheduled only.
     */
    public function cancel(User $user, Maintenance $maintenance): bool
    {
        return $maintenance->status === MaintenanceStatus::Scheduled && $this->isMember($user, $maintenance);
    }

    /**
     * Whether the user can mark the maintenance completed: in progress only.
     */
    public function complete(User $user, Maintenance $maintenance): bool
    {
        return $maintenance->status === MaintenanceStatus::InProgress && $this->isMember($user, $maintenance);
    }

    private function isMember(User $user, Maintenance $maintenance): bool
    {
        /** @var System $system */
        $system = $maintenance->system;

        return $system->hasMember($user);
    }
}
