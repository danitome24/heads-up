<?php

use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\Maintenance;
use App\Models\System;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the dashboard shows every system with its status, never its members', function () {
    $member = User::factory()->create(['email' => 'ada@example.com']);
    System::factory()->withMember($member)->create(['name' => 'Payments API', 'description' => 'Takes payments']);
    $checkout = System::factory()->withMember($member)->create(['name' => 'Checkout', 'description' => null]);
    Incident::factory()->for($checkout)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('systems', 2)
            ->where('systems.0', [
                'id' => $checkout->id,
                'name' => 'Checkout',
                'description' => null,
                'status' => 'incident',
                'is_member' => false,
                'is_subscribed' => false,
            ])
            ->where('systems.1.name', 'Payments API')
            ->where('systems.1.status', 'operational'))
        ->assertDontSee('ada@example.com');
});

test('the dashboard marks the systems the user is a member of or subscribed to', function () {
    $user = User::factory()->create();
    System::factory()->withMember($user)->create(['name' => 'Database']);
    $api = System::factory()->withMember(User::factory()->create())->create(['name' => 'API']);
    $api->userSubscribers()->attach($user);
    System::factory()->withMember(User::factory()->create())->create(['name' => 'Checkout']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('systems', 3)
            ->where('systems.0.name', 'API')
            ->where('systems.0.is_member', false)
            ->where('systems.0.is_subscribed', true)
            ->where('systems.1.name', 'Checkout')
            ->where('systems.1.is_member', false)
            ->where('systems.1.is_subscribed', false)
            ->where('systems.2.name', 'Database')
            ->where('systems.2.is_member', true));
});

test('the dashboard lists open incidents and scheduled or in-progress maintenances, soonest first', function () {
    $system = System::factory()->withMember(User::factory()->create())->create(['name' => 'Payments API']);
    $incident = Incident::factory()->for($system)->create(['title' => 'API is down']);
    Incident::factory()->for($system)->resolved()->create();
    $later = Maintenance::factory()->for($system)->scheduled()->create([
        'title' => 'Database upgrade',
        'scheduled_start' => now()->addDays(2),
        'estimated_end' => now()->addDays(2)->addHours(2),
    ]);
    $now = Maintenance::factory()->for($system)->inProgress()->create(['title' => 'Cache flush']);
    Maintenance::factory()->for($system)->completed()->create();
    Maintenance::factory()->for($system)->cancelled()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('openIncidents', 1)
            ->where('openIncidents.0.id', $incident->id)
            ->where('openIncidents.0.title', 'API is down')
            ->where('openIncidents.0.system', ['id' => $system->id, 'name' => 'Payments API'])
            ->has('maintenances', 2)
            ->where('maintenances.0.id', $now->id)
            ->where('maintenances.0.status', 'in_progress')
            ->where('maintenances.1.id', $later->id)
            ->where('maintenances.1.system', ['id' => $system->id, 'name' => 'Payments API']));
});

test('with nothing going on the dashboard has no incidents or maintenances', function () {
    System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('systems.0.status', 'operational')
            ->has('openIncidents', 0)
            ->has('maintenances', 0));
});

test('each open incident shows its latest update and whether the user can act on it', function () {
    $user = User::factory()->create();
    $mine = System::factory()->withMember($user)->create(['name' => 'Database']);
    $other = System::factory()->withMember(User::factory()->create())->create(['name' => 'API']);
    $incident = Incident::factory()->for($mine)->create(['created_at' => now()->subHour()]);
    IncidentUpdate::factory()->for($incident)->create(['message' => 'Looking into it', 'created_at' => now()->subMinutes(30)]);
    IncidentUpdate::factory()->for($incident)->create(['message' => 'Fix deployed', 'created_at' => now()->subMinutes(5)]);
    Incident::factory()->for($other)->create(['created_at' => now()]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('openIncidents', 2)
            ->where('openIncidents.0.system.name', 'API')
            ->where('openIncidents.0.can_manage', false)
            ->where('openIncidents.0.latest_update', null)
            ->where('openIncidents.1.id', $incident->id)
            ->where('openIncidents.1.can_manage', true)
            ->where('openIncidents.1.updates_count', 2)
            ->where('openIncidents.1.latest_update.message', 'Fix deployed'));
});
