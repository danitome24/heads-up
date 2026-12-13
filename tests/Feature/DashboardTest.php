<?php

use App\Models\Incident;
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

test('the dashboard lists only the systems the user is a member of, with their status', function () {
    $user = User::factory()->create();
    $mine = System::factory()->withMember($user)->create(['name' => 'Payments API']);
    Incident::factory()->for($mine)->create();
    System::factory()->withMember(User::factory()->create())->create(['name' => 'Checkout']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard')
            ->has('memberSystems', 1)
            ->where('memberSystems.0.name', 'Payments API')
            ->where('memberSystems.0.status', 'incident')
            ->has('subscribedSystems', 0));
});

test('a user with no systems gets empty lists', function () {
    System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('memberSystems', 0)
            ->has('subscribedSystems', 0)
            ->has('openIncidents', 0)
            ->has('upcomingMaintenances', 0));
});

test('the dashboard lists the systems the user is subscribed to', function () {
    $user = User::factory()->create();
    $api = System::factory()->withMember(User::factory()->create())->create(['name' => 'API']);
    System::factory()->withMember(User::factory()->create())->create(['name' => 'Checkout']);
    $api->userSubscribers()->attach($user);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('memberSystems', 0)
            ->has('subscribedSystems', 1)
            ->where('subscribedSystems.0.name', 'API')
            ->where('subscribedSystems.0.status', 'operational'));
});

test('the dashboard shows open incidents and upcoming maintenances only on the user\'s systems', function () {
    $user = User::factory()->create();
    $mine = System::factory()->withMember($user)->create(['name' => 'Payments API']);
    $subscribed = System::factory()->withMember(User::factory()->create())->create(['name' => 'API']);
    $subscribed->userSubscribers()->attach($user);
    $other = System::factory()->withMember(User::factory()->create())->create(['name' => 'Checkout']);

    $incident = Incident::factory()->for($subscribed)->create(['title' => 'API is down']);
    Incident::factory()->for($mine)->resolved()->create();
    Incident::factory()->for($other)->create();
    $maintenance = Maintenance::factory()->for($mine)->scheduled()->create(['title' => 'Database upgrade']);
    Maintenance::factory()->for($mine)->completed()->create();
    Maintenance::factory()->for($other)->scheduled()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('openIncidents', 1)
            ->where('openIncidents.0.id', $incident->id)
            ->where('openIncidents.0.title', 'API is down')
            ->where('openIncidents.0.system', ['id' => $subscribed->id, 'name' => 'API'])
            ->has('upcomingMaintenances', 1)
            ->where('upcomingMaintenances.0.id', $maintenance->id)
            ->where('upcomingMaintenances.0.system', ['id' => $mine->id, 'name' => 'Payments API']));
});
