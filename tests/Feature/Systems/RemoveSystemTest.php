<?php

use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\Maintenance;
use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

test('a member can remove a system by confirming its name', function () {
    Notification::fake();

    $member = User::factory()->create();
    $otherMember = User::factory()->create();
    $system = System::factory()->withMember($member)->withMember($otherMember)->create(['name' => 'Payments API']);

    $this->actingAs($member)
        ->delete(route('systems.destroy', $system), ['confirmation' => 'Payments API'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.index'));

    expect($system->fresh())->toBeNull()
        ->and(DB::table('system_members')->count())->toBe(0)
        ->and($member->fresh())->not->toBeNull();

    Notification::assertNothingSent();
});

test('removal without confirmation is refused', function (?string $confirmation) {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create(['name' => 'Payments API']);

    $this->actingAs($member)
        ->delete(route('systems.destroy', $system), ['confirmation' => $confirmation])
        ->assertSessionHasErrors('confirmation');

    expect($system->fresh())->not->toBeNull()
        ->and($system->members()->count())->toBe(1);
})->with([
    'missing' => [null],
    'wrong name' => ['Other'],
    'different case' => ['payments api'],
]);

test('a non-member cannot remove a system', function () {
    $system = System::factory()->withMember(User::factory()->create())->create(['name' => 'Payments API']);

    $this->actingAs(User::factory()->create())
        ->delete(route('systems.destroy', $system), ['confirmation' => 'Payments API'])
        ->assertForbidden();

    expect($system->fresh())->not->toBeNull();
});

test('a system with an open incident cannot be removed', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create(['name' => 'Payments API']);
    Incident::factory()->for($system)->create(['title' => 'Database is down']);

    $this->actingAs($member)
        ->delete(route('systems.destroy', $system), ['confirmation' => 'Payments API'])
        ->assertSessionHasErrors(['confirmation' => 'Resolve the open incident "Database is down" before removing this system.']);

    expect($system->fresh())->not->toBeNull()
        ->and($system->incidents()->count())->toBe(1);
});

test('removing a system also removes its resolved incidents and their updates', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create(['name' => 'Payments API']);
    $incident = Incident::factory()->for($system)->resolved()->create();
    IncidentUpdate::factory()->for($incident)->create();

    $this->actingAs($member)
        ->delete(route('systems.destroy', $system), ['confirmation' => 'Payments API'])
        ->assertSessionHasNoErrors();

    expect(Incident::count())->toBe(0)
        ->and(IncidentUpdate::count())->toBe(0);
});

test('a system with a scheduled or in-progress maintenance cannot be removed', function (string $state) {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create(['name' => 'Payments API']);
    Maintenance::factory()->for($system)->{$state}()->create(['title' => 'Database upgrade']);

    $this->actingAs($member)
        ->delete(route('systems.destroy', $system), ['confirmation' => 'Payments API'])
        ->assertSessionHasErrors(['confirmation' => 'This system has the maintenance "Database upgrade" ('.($state === 'inProgress' ? 'in progress' : 'scheduled').'). Complete or cancel it before removing the system.']);

    expect($system->fresh())->not->toBeNull();
})->with(['scheduled' => ['scheduled'], 'in progress' => ['inProgress']]);

test('removing a system also removes its completed and cancelled maintenances', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create(['name' => 'Payments API']);
    Maintenance::factory()->for($system)->completed()->create();
    Maintenance::factory()->for($system)->cancelled()->create();

    $this->actingAs($member)
        ->delete(route('systems.destroy', $system), ['confirmation' => 'Payments API'])
        ->assertSessionHasNoErrors();

    expect(Maintenance::query()->count())->toBe(0);
});
