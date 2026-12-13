<?php

use App\Enums\IncidentStatus;
use App\Events\Incidents\IncidentResolved;
use App\Models\Incident;
use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\Event;

test('a member can resolve an open incident with a closing message', function () {
    Event::fake([IncidentResolved::class]);

    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    $incident = Incident::factory()->for($system)->create();

    $this->actingAs($member)
        ->post(route('systems.incidents.resolve', [$system, $incident]), ['closing_message' => 'Back to normal.'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.show', $system));

    $incident->refresh();

    expect($incident->status)->toBe(IncidentStatus::Resolved)
        ->and($incident->closing_message)->toBe('Back to normal.')
        ->and($incident->resolved_at)->not->toBeNull()
        ->and($incident->resolved_by_id)->toBe($member->id);

    Event::assertDispatchedTimes(IncidentResolved::class, 1);
    Event::assertDispatched(IncidentResolved::class, fn (IncidentResolved $event) => $event->incident->is($incident));
});

test('the closing message is optional', function (?string $closingMessage) {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    $incident = Incident::factory()->for($system)->create();

    $this->actingAs($member)
        ->post(route('systems.incidents.resolve', [$system, $incident]), ['closing_message' => $closingMessage])
        ->assertSessionHasNoErrors();

    expect($incident->fresh()->status)->toBe(IncidentStatus::Resolved)
        ->and($incident->fresh()->closing_message)->toBeNull();
})->with([
    'missing' => [null],
    'blank' => ['   '],
]);

test('a non-member cannot resolve an incident', function () {
    $system = System::factory()->withMember(User::factory()->create())->create();
    $incident = Incident::factory()->for($system)->create();

    $this->actingAs(User::factory()->create())
        ->post(route('systems.incidents.resolve', [$system, $incident]))
        ->assertForbidden();

    expect($incident->fresh()->status)->toBe(IncidentStatus::Open);
});

test('a resolved incident cannot be resolved again', function () {
    Event::fake([IncidentResolved::class]);

    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    $incident = Incident::factory()->for($system)->resolved('Fixed.')->create();

    $this->actingAs($member)
        ->post(route('systems.incidents.resolve', [$system, $incident]), ['closing_message' => 'Overwritten?'])
        ->assertSessionHasErrors(['incident' => 'This incident is resolved: it is read-only.']);

    expect($incident->fresh()->closing_message)->toBe('Fixed.');
    Event::assertNotDispatched(IncidentResolved::class);
});
