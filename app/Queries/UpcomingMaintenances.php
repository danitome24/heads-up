<?php

namespace App\Queries;

use App\Models\Maintenance;

/**
 * Maintenances that are scheduled or in progress, soonest first, with their system.
 */
class UpcomingMaintenances
{
    /**
     * @param  list<int>|null  $systemIds  Only these systems; every system when null.
     * @return list<array{id: int, title: string, status: string, scheduled_start: string, estimated_end: string, system: array{id: int, name: string}}>
     */
    public function get(?array $systemIds = null): array
    {
        return array_values(Maintenance::query()
            ->active()
            ->when($systemIds !== null, fn ($query) => $query->whereIn('system_id', $systemIds))
            ->with('system:id,name')
            ->orderBy('scheduled_start')
            ->orderBy('id')
            ->get(['id', 'system_id', 'title', 'status', 'scheduled_start', 'estimated_end'])
            ->map(fn (Maintenance $maintenance) => [
                'id' => $maintenance->id,
                'title' => $maintenance->title,
                'status' => $maintenance->status->value,
                'scheduled_start' => $maintenance->scheduled_start->toIso8601String(),
                'estimated_end' => $maintenance->estimated_end->toIso8601String(),
                'system' => ['id' => $maintenance->system->id, 'name' => $maintenance->system->name],
            ])
            ->all());
    }
}
