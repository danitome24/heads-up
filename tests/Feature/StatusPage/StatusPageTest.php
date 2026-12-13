<?php

use App\Models\Incident;
use App\Models\Maintenance;
use App\Models\System;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests see every system with its status', function () {
    $member = User::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.com']);
    System::factory()->withMember($member)->create(['name' => 'Payments API', 'description' => 'Takes payments']);
    $checkout = System::factory()->withMember($member)->create(['name' => 'Checkout', 'description' => null]);
    Incident::factory()->for($checkout)->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('status-page')
            ->has('systems', 2)
            ->where('systems.0', ['id' => $checkout->id, 'name' => 'Checkout', 'description' => null, 'status' => 'incident'])
            ->where('systems.1.name', 'Payments API')
            ->where('systems.1.description', 'Takes payments')
            ->where('systems.1.status', 'operational'));
});

test('guests see no member data, incidents or maintenances', function () {
    $member = User::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.com']);
    $system = System::factory()->withMember($member)->create(['name' => 'Payments API']);
    Incident::factory()->for($system)->create(['title' => 'Database is down']);
    Maintenance::factory()->for($system)->scheduled()->create(['title' => 'Database upgrade']);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('upcomingMaintenances', null)
            ->has('systems.0', fn (Assert $row) => $row->hasAll(['id', 'name', 'description', 'status'])))
        ->assertDontSee('ada@example.com')
        ->assertDontSee('Ada Lovelace')
        ->assertDontSee('Database is down')
        ->assertDontSee('Database upgrade');
});

test('logged-in users also see the scheduled and in-progress maintenances, soonest first', function () {
    $system = System::factory()->withMember(User::factory()->create())->create(['name' => 'Payments API']);
    $later = Maintenance::factory()->for($system)->scheduled()->create([
        'title' => 'Database upgrade',
        'scheduled_start' => now()->addDays(2),
        'estimated_end' => now()->addDays(2)->addHours(2),
    ]);
    $now = Maintenance::factory()->for($system)->inProgress()->create(['title' => 'Cache flush']);
    Maintenance::factory()->for($system)->completed()->create();
    Maintenance::factory()->for($system)->cancelled()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('systems.0.status', 'under_maintenance')
            ->has('upcomingMaintenances', 2)
            ->where('upcomingMaintenances.0.id', $now->id)
            ->where('upcomingMaintenances.0.status', 'in_progress')
            ->where('upcomingMaintenances.0.system', ['id' => $system->id, 'name' => 'Payments API'])
            ->where('upcomingMaintenances.1.id', $later->id)
            ->where('upcomingMaintenances.1.title', 'Database upgrade'));
});
