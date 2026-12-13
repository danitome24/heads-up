<?php

namespace App\Actions\Incidents;

use App\Enums\IncidentStatus;
use App\Events\Incidents\IncidentResolved;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResolveIncident
{
    /**
     * Resolve an open incident, with an optional closing message. It becomes read-only history.
     *
     * @throws ValidationException
     */
    public function handle(Incident $incident, User $resolver, ?string $closingMessage): Incident
    {
        return DB::transaction(function () use ($incident, $resolver, $closingMessage) {
            EnsureIncidentIsOpen::lock($incident);

            $incident->fill([
                'status' => IncidentStatus::Resolved,
                'closing_message' => $closingMessage,
                'resolved_at' => now(),
            ]);
            $incident->resolvedBy()->associate($resolver);
            $incident->save();

            IncidentResolved::dispatch($incident);

            return $incident;
        });
    }
}
