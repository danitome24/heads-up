<?php

namespace App\Actions\Incidents;

use App\Models\Incident;
use Illuminate\Validation\ValidationException;

/**
 * Shared guard for the actions that change an incident: resolved incidents are read-only.
 */
final class EnsureIncidentIsOpen
{
    /**
     * Lock the incident's row for the current transaction and refuse if it is no longer open.
     *
     * @throws ValidationException
     */
    public static function lock(Incident $incident): void
    {
        $current = Incident::query()->whereKey($incident->getKey())->lockForUpdate()->firstOrFail();

        if (! $current->isOpen()) {
            throw ValidationException::withMessages([
                'incident' => __('This incident is resolved: it is read-only.'),
            ]);
        }
    }
}
