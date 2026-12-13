<?php

use App\Events\Incidents\IncidentUpdateAdded;
use App\Models\Incident;
use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\Event;

test('a member can add updates to an open incident, listed in order', function () {
    Event::fake([IncidentUpdateAdded::class]);

    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    $incident = Incident::factory()->for($system)->create();

    $this->actingAs($member)
        ->post(route('systems.incidents.updates.store', [$system, $incident]), ['message' => 'We found the cause.'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.show', $system));

    $this->travel(5)->minutes();

    $this->actingAs($member)
        ->post(route('systems.incidents.updates.store', [$system, $incident]), ['message' => 'A fix is rolling out.'])
        ->assertSessionHasNoErrors();

    $updates = $incident->updates()->get();

    expect($updates->pluck('message')->all())->toBe(['We found the cause.', 'A fix is rolling out.'])
        ->and($updates->first()->author_id)->toBe($member->id)
        ->and($updates->first()->created_at->lessThan($updates->last()->created_at))->toBeTrue();

    Event::assertDispatchedTimes(IncidentUpdateAdded::class, 2);
    Event::assertDispatched(IncidentUpdateAdded::class, fn (IncidentUpdateAdded $event) => $event->update->is($updates->last()));
});

test('a non-member cannot add an update', function () {
    $system = System::factory()->withMember(User::factory()->create())->create();
    $incident = Incident::factory()->for($system)->create();

    $this->actingAs(User::factory()->create())
        ->post(route('systems.incidents.updates.store', [$system, $incident]), ['message' => 'Hi.'])
        ->assertForbidden();

    expect($incident->updates()->count())->toBe(0);
});

test('an update needs a message', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    $incident = Incident::factory()->for($system)->create();

    $this->actingAs($member)
        ->post(route('systems.incidents.updates.store', [$system, $incident]), ['message' => ''])
        ->assertSessionHasErrors('message');

    expect($incident->updates()->count())->toBe(0);
});

test('a resolved incident takes no more updates', function () {
    Event::fake([IncidentUpdateAdded::class]);

    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    $incident = Incident::factory()->for($system)->resolved()->create();

    $this->actingAs($member)
        ->post(route('systems.incidents.updates.store', [$system, $incident]), ['message' => 'Late news.'])
        ->assertSessionHasErrors(['incident' => 'This incident is resolved: it is read-only.']);

    expect($incident->updates()->count())->toBe(0);
    Event::assertNotDispatched(IncidentUpdateAdded::class);
});

test('an incident is only reachable through its own system', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    $otherIncident = Incident::factory()->for(System::factory()->withMember($member))->create();

    $this->actingAs($member)
        ->post(route('systems.incidents.updates.store', [$system, $otherIncident]), ['message' => 'Hi.'])
        ->assertNotFound();

    $this->actingAs($member)
        ->get(route('systems.incidents.show', [$system, $otherIncident]))
        ->assertNotFound();
});
