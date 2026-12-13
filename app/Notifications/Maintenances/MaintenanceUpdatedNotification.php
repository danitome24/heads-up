<?php

namespace App\Notifications\Maintenances;

use App\Models\Maintenance;
use App\Queries\AudienceReason;
use Carbon\CarbonInterface;

class MaintenanceUpdatedNotification extends MaintenanceNotification
{
    /**
     * @param  list<string>  $changed  the attributes that changed
     */
    public function __construct(
        Maintenance $maintenance,
        public readonly array $changed,
        AudienceReason $reason,
        CarbonInterface $occurredAt,
    ) {
        parent::__construct($maintenance, $reason, $occurredAt);
    }

    protected function subject(): string
    {
        return __('Maintenance updated: :title', ['title' => $this->maintenance->title]);
    }

    protected function happened(): string
    {
        return __('The maintenance on :system was updated', ['system' => $this->system()->name]);
    }

    protected function details(): array
    {
        $labels = [
            'title' => __('title'),
            'description' => __('description'),
            'scheduled_start' => __('scheduled start'),
            'estimated_end' => __('estimated end'),
        ];

        $changed = array_map(fn (string $attribute): string => $labels[$attribute] ?? $attribute, $this->changed);

        return [
            __('Changed: :attributes.', ['attributes' => implode(', ', $changed)]),
            ...parent::details(),
        ];
    }
}
