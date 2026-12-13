<?php

use App\Actions\Users\DeleteAccount;
use App\Models\System;
use App\Models\User;
use Illuminate\Validation\ValidationException;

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

test('the error names every system the user is the only member of', function () {
    $user = User::factory()->create();
    System::factory()->withMember($user)->create(['name' => 'Payments API']);
    System::factory()->withMember($user)->create(['name' => 'Checkout']);
    System::factory()->withMember($user)->create(['name' => 'Search']);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors(['account' => 'You are the only member of Checkout, Payments API and Search. Add another member or remove the system first.']);

    expect($user->fresh())->not->toBeNull();
});

test('the account action refuses to delete the only member of a system', function () {
    $user = User::factory()->create();
    System::factory()->withMember($user)->create(['name' => 'Payments API']);

    expect(fn () => app(DeleteAccount::class)->handle($user))->toThrow(ValidationException::class);

    expect($user->fresh())->not->toBeNull();
});
