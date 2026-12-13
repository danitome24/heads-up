<?php

use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\DB;

test('a member can add a registered user as a member by email', function () {
    $member = User::factory()->create();
    $newcomer = User::factory()->create(['email' => 'ada@example.com']);
    $system = System::factory()->withMember($member)->create();

    $this->actingAs($member)
        ->post(route('systems.members.store', $system), ['email' => 'ada@example.com'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.show', $system));

    expect($system->hasMember($newcomer))->toBeTrue()
        ->and($system->members()->count())->toBe(2);
});

test('a non-member cannot add members', function () {
    $system = System::factory()->withMember(User::factory()->create())->create();
    $outsider = User::factory()->create();

    $this->actingAs($outsider)
        ->post(route('systems.members.store', $system), ['email' => $outsider->email])
        ->assertForbidden();

    expect($system->hasMember($outsider))->toBeFalse();
});

test('adding a user who does not exist is a validation error', function (?string $email) {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();

    $this->actingAs($member)
        ->post(route('systems.members.store', $system), ['email' => $email])
        ->assertSessionHasErrors('email');

    expect($system->members()->count())->toBe(1);
})->with([
    'missing' => [null],
    'not an email' => ['ada'],
    'not registered' => ['nobody@example.com'],
]);

test('adding an existing member changes nothing', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();

    $this->actingAs($member)
        ->post(route('systems.members.store', $system), ['email' => $member->email])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.show', $system));

    expect(DB::table('system_members')->where('system_id', $system->id)->count())->toBe(1);
});

test('the email is matched regardless of case', function () {
    $member = User::factory()->create();
    $newcomer = User::factory()->create(['email' => 'ada@example.com']);
    $system = System::factory()->withMember($member)->create();

    $this->actingAs($member)
        ->post(route('systems.members.store', $system), ['email' => ' Ada@Example.COM '])
        ->assertSessionHasNoErrors();

    expect($system->hasMember($newcomer))->toBeTrue();
});

test('adding a user subscriber as a member removes their subscription', function () {
    $member = User::factory()->create();
    $subscriber = User::factory()->create(['email' => 'ada@example.com']);
    $system = System::factory()->withMember($member)->create();
    $system->userSubscribers()->attach($subscriber);

    $this->actingAs($member)
        ->post(route('systems.members.store', $system), ['email' => 'ada@example.com'])
        ->assertSessionHasNoErrors();

    expect($system->hasMember($subscriber))->toBeTrue()
        ->and($system->hasUserSubscriber($subscriber))->toBeFalse();
});
