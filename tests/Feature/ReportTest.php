<?php

use App\Models\Incident;
use App\Models\System;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $this->get(route('report'))->assertRedirect(route('login'));
});

test('a user can report only on the systems they are a member of', function () {
    $user = User::factory()->create();
    $database = System::factory()->withMember($user)->create(['name' => 'Database']);
    $api = System::factory()->withMember($user)->create(['name' => 'API']);
    $incident = Incident::factory()->for($api)->create();
    System::factory()->withMember(User::factory()->create())->create(['name' => 'Checkout']);

    $this->actingAs($user)
        ->get(route('report'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('report')
            ->where('systems', [
                ['id' => $api->id, 'name' => 'API', 'open_incident_id' => $incident->id],
                ['id' => $database->id, 'name' => 'Database', 'open_incident_id' => null],
            ])
            ->where('type', null)
            ->where('selectedSystemId', null));
});

test('the type and system can be preselected, but only with a system the user is a member of', function () {
    $user = User::factory()->create();
    $database = System::factory()->withMember($user)->create();
    $other = System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs($user)
        ->get(route('report', ['type' => 'maintenance', 'system' => $database->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('type', 'maintenance')
            ->where('selectedSystemId', $database->id));

    $this->actingAs($user)
        ->get(route('report', ['type' => 'outage', 'system' => $other->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('type', null)
            ->where('selectedSystemId', null));
});

test('a user who is a member of no system gets an empty list', function () {
    System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs(User::factory()->create())
        ->get(route('report'))
        ->assertInertia(fn (Assert $page) => $page->has('systems', 0));
});
