<?php

use App\Models\System;
use App\Models\User;

test('the only member of a system cannot delete their account', function () {
    $user = User::factory()->create();
    $system = System::factory()->withMember($user)->create(['name' => 'Payments API']);

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors(['account' => 'You are the only member of Payments API. Add another member or remove the system first.'])
        ->assertRedirect(route('profile.edit'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh())->not->toBeNull()
        ->and($system->hasMember($user))->toBeTrue();
});

test('a member of a system with other members can delete their account', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $system = System::factory()->withMember($user)->withMember($other)->create();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    expect($user->fresh())->toBeNull()
        ->and($system->members()->pluck('users.id')->all())->toBe([$other->id]);
});
