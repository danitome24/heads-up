<?php

use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\System;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the system page shows the open incident with its updates and the resolved history', function () {
    $member = User::factory()->create(['name' => 'Luis']);
    $system = System::factory()->withMember($member)->create();
    $old = Incident::factory()->for($system)->resolved('Fixed.')->create(['title' => 'Old outage', 'resolved_at' => now()->subDays(2)]);
    $older = Incident::factory()->for($system)->resolved()->create(['title' => 'Older outage', 'resolved_at' => now()->subDays(5)]);
    $open = Incident::factory()->for($system)->for($member, 'author')->create(['title' => 'Database is down']);
    IncidentUpdate::factory()->for($open)->for($member, 'author')->create(['message' => 'Investigating.']);

    $this->actingAs(User::factory()->create())
        ->get(route('systems.show', $system))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('systems/show')
            ->where('openIncident.id', $open->id)
            ->where('openIncident.title', 'Database is down')
            ->where('openIncident.status', 'open')
            ->where('openIncident.author.name', 'Luis')
            ->has('openIncident.updates', 1)
            ->where('openIncident.updates.0.message', 'Investigating.')
            ->where('openIncident.updates.0.author.name', 'Luis')
            ->has('pastIncidents', 2)
            ->where('pastIncidents.0.id', $old->id)
            ->where('pastIncidents.1.id', $older->id)
        );
});

test('a system without incidents shows none', function () {
    $system = System::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('systems.show', $system))
        ->assertInertia(fn (Assert $page) => $page
            ->where('openIncident', null)
            ->has('pastIncidents', 0)
        );
});

test('anyone logged in can read a resolved incident and its timeline, read-only', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    $incident = Incident::factory()->for($system)->resolved('Back to normal.')->create(['title' => 'Old outage']);
    $incident->resolvedBy()->associate($member)->save();
    IncidentUpdate::factory()->for($incident)->create(['message' => 'Found it.']);

    $this->actingAs(User::factory()->create())
        ->get(route('systems.incidents.show', [$system, $incident]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('incidents/show')
            ->where('system.id', $system->id)
            ->where('incident.title', 'Old outage')
            ->where('incident.status', 'resolved')
            ->where('incident.closing_message', 'Back to normal.')
            ->where('incident.resolved_by.id', $member->id)
            ->where('incident.updates.0.message', 'Found it.')
            ->where('canManage', false)
        );
});

test('guests cannot see incidents', function () {
    $incident = Incident::factory()->create();

    $this->get(route('systems.incidents.show', [$incident->system, $incident]))
        ->assertRedirect(route('login'));
});
