<?php

namespace App\Enums;

/**
 * scheduled ──► in_progress ──► completed, or scheduled ──► cancelled.
 */
enum MaintenanceStatus: string
{
    case Scheduled = 'scheduled';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Scheduled and in-progress maintenances are ongoing: they block removing their system.
     */
    public function isActive(): bool
    {
        return $this === self::Scheduled || $this === self::InProgress;
    }

    /**
     * Completed and cancelled maintenances are read-only history.
     */
    public function isHistory(): bool
    {
        return ! $this->isActive();
    }

    /**
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return [self::Scheduled->value, self::InProgress->value];
    }
}
