<?php

namespace App\Notifications\Maintenances;

use App\Models\Maintenance;
use App\Models\System;
use App\Notifications\EventNotification;
use App\Queries\AudienceReason;
use Carbon\CarbonInterface;

/**
 * An email about an event on a maintenance: its description and dates come after the title.
 */
abstract class MaintenanceNotification extends EventNotification
{
    public function __construct(
        public readonly Maintenance $maintenance,
        AudienceReason $reason,
        CarbonInterface $occurredAt,
    ) {
        parent::__construct($reason, $occurredAt);
    }

    protected function system(): System
    {
        return $this->maintenance->system;
    }

    protected function title(): string
    {
        return $this->maintenance->title;
    }

    protected function details(): array
    {
        return [
            $this->maintenance->description,
            __('Scheduled start: :date', ['date' => self::formatDate($this->maintenance->scheduled_start)]),
            __('Estimated end: :date', ['date' => self::formatDate($this->maintenance->estimated_end)]),
        ];
    }

    protected function actionText(): string
    {
        return __('View the maintenance');
    }

    protected function url(): string
    {
        return route('systems.maintenances.show', [$this->maintenance->system_id, $this->maintenance]);
    }
}
