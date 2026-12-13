<?php

namespace App\Actions\Incidents;

use App\Enums\IncidentStatus;
use App\Events\Incidents\IncidentPublished;
use App\Models\Incident;
use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublishIncident
{
    /**
     * Publish an open incident on the system. Refused while the system already has one open.
     *
     * @param  array{title: string, description: string}  $attributes
     *
     * @throws ValidationException
     */
    public function handle(System $system, User $author, array $attributes): Incident
    {
        return DB::transaction(function () use ($system, $author, $attributes) {
            // Lock the system so two concurrent publishes can't both pass the check below.
            System::query()->whereKey($system->getKey())->lockForUpdate()->firstOrFail();

            $open = $system->openIncident()->first();

            if ($open !== null) {
                throw ValidationException::withMessages([
                    'incident' => __('This system already has an open incident, ":title". Add an update to it instead.', ['title' => $open->title]),
                ]);
            }

            $incident = new Incident([...$attributes, 'status' => IncidentStatus::Open]);
            $incident->system()->associate($system);
            $incident->author()->associate($author);
            $incident->save();

            IncidentPublished::dispatch($incident);

            return $incident;
        });
    }
}
