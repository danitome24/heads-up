<?php

use App\Enums\IncidentStatus;
use App\Events\Incidents\IncidentPublished;
use App\Models\Incident;
use App\Models\System;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Event;

test('a member can publish an incident', function () {
    Event::fake([IncidentPublished::class]);

    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();

    $this->actingAs($member)
        ->post(route('systems.incidents.store', $system), ['title' => 'Database is down', 'description' => 'Writes fail.'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.show', $system));

    $incident = $system->incidents()->sole();

    expect($incident->title)->toBe('Database is down')
        ->and($incident->description)->toBe('Writes fail.')
        ->and($incident->status)->toBe(IncidentStatus::Open)
        ->and($incident->author_id)->toBe($member->id);

    Event::assertDispatchedTimes(IncidentPublished::class, 1);
    Event::assertDispatched(IncidentPublished::class, fn (IncidentPublished $event) => $event->incident->is($incident));
});

test('a non-member cannot publish an incident', function () {
    Event::fake([IncidentPublished::class]);

    $system = System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs(User::factory()->create())
        ->post(route('systems.incidents.store', $system), ['title' => 'Database is down', 'description' => 'Writes fail.'])
        ->assertForbidden();

    expect(Incident::count())->toBe(0);
    Event::assertNotDispatched(IncidentPublished::class);
});

test('publishing needs a title and a description', function (array $data, string $error) {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();

    $this->actingAs($member)
        ->post(route('systems.incidents.store', $system), $data)
        ->assertSessionHasErrors($error);

    expect(Incident::count())->toBe(0);
})->with([
    'no title' => [['description' => 'Writes fail.'], 'title'],
    'no description' => [['title' => 'Database is down'], 'description'],
]);

test('a system cannot have a second open incident', function () {
    Event::fake([IncidentPublished::class]);

    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    Incident::factory()->for($system)->create(['title' => 'Database is down']);

    $this->actingAs($member)
        ->post(route('systems.incidents.store', $system), ['title' => 'Still down', 'description' => 'Again.'])
        ->assertSessionHasErrors(['incident' => 'This system already has an open incident, "Database is down". Add an update to it instead.']);

    expect($system->incidents()->count())->toBe(1);
    Event::assertNotDispatched(IncidentPublished::class);
});

test('the database refuses a second open incident on the same system', function () {
    $system = System::factory()->create();
    Incident::factory()->for($system)->create();

    expect(fn () => Incident::factory()->for($system)->create())
        ->toThrow(UniqueConstraintViolationException::class);
});

test('a new incident can be published once the previous one is resolved', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    Incident::factory()->for($system)->resolved()->create();

    $this->actingAs($member)
        ->post(route('systems.incidents.store', $system), ['title' => 'Down again', 'description' => 'Again.'])
        ->assertSessionHasNoErrors();

    expect($system->incidents()->count())->toBe(2)
        ->and($system->openIncident()->sole()->title)->toBe('Down again');
});
