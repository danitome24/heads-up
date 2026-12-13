<?php

namespace App\Enums;

/**
 * A system's current status. Derived from its open incident and in-progress maintenances, never stored.
 */
enum SystemStatus: string
{
    case Operational = 'operational';
    case UnderMaintenance = 'under_maintenance';
    case Incident = 'incident';

    /**
     * An open incident wins over an in-progress maintenance: unplanned problems come first.
     */
    public static function derive(bool $hasOpenIncident, bool $hasMaintenanceInProgress): self
    {
        return match (true) {
            $hasOpenIncident => self::Incident,
            $hasMaintenanceInProgress => self::UnderMaintenance,
            default => self::Operational,
        };
    }
}
