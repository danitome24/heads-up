<?php

namespace App\Queries;

use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\User;

/**
 * An incident with its timeline of updates, as the system and incident pages show it.
 */
class IncidentDetails
{
    /**
     * @return array<string, mixed>
     */
    public function get(Incident $incident): array
    {
        $incident->loadMissing(['author:id,name', 'resolvedBy:id,name', 'updates.author:id,name']);

        return [
            'id' => $incident->id,
            'title' => $incident->title,
            'description' => $incident->description,
            'status' => $incident->status->value,
            'closing_message' => $incident->closing_message,
            'created_at' => $incident->created_at?->toIso8601String(),
            'resolved_at' => $incident->resolved_at?->toIso8601String(),
            'author' => $this->person($incident->author),
            'resolved_by' => $this->person($incident->resolvedBy),
            'updates' => $incident->updates->map(fn (IncidentUpdate $update) => [
                'id' => $update->id,
                'message' => $update->message,
                'created_at' => $update->created_at?->toIso8601String(),
                'author' => $this->person($update->author),
            ])->all(),
        ];
    }

    /**
     * @return array{id: int, name: string}|null
     */
    private function person(?User $user): ?array
    {
        return $user === null ? null : ['id' => $user->id, 'name' => $user->name];
    }
}
