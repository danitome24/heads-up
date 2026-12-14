<?php

use App\Models\Incident;
use App\Models\System;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests see the welcome page without any system data', function () {
    $member = User::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.com']);
    $system = System::factory()->withMember($member)->create(['name' => 'Payments API']);
    Incident::factory()->for($system)->create(['title' => 'Database is down']);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('welcome')
            ->missing('systems')
            ->missing('openIncidents')
            ->missing('upcomingMaintenances'))
        ->assertDontSee('Payments API')
        ->assertDontSee('ada@example.com')
        ->assertDontSee('Database is down');
});

test('logged-in users go straight to their dashboard', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertRedirect(route('dashboard'));
});
