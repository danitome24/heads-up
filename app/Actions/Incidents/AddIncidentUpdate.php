<?php

namespace App\Actions\Incidents;

use App\Events\Incidents\IncidentUpdateAdded;
use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AddIncidentUpdate
{
    /**
     * Add a progress update to an open incident. Resolved incidents are read-only.
     *
     * @throws ValidationException
     */
    public function handle(Incident $incident, User $author, string $message): IncidentUpdate
    {
        return DB::transaction(function () use ($incident, $author, $message) {
            EnsureIncidentIsOpen::lock($incident);

            $update = new IncidentUpdate(['message' => $message]);
            $update->incident()->associate($incident);
            $update->author()->associate($author);
            $update->save();

            IncidentUpdateAdded::dispatch($update);

            return $update;
        });
    }
}
