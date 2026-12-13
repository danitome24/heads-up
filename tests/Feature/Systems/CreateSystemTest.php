<?php

use App\Models\System;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

test('any logged-in user can create a system and becomes its only member', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('systems.store'), [
            'name' => 'Payments API',
            'description' => 'Charges cards.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.show', System::firstOrFail()));

    $system = System::firstOrFail();

    expect($system->name)->toBe('Payments API')
        ->and($system->description)->toBe('Charges cards.')
        ->and($system->members->modelKeys())->toBe([$user->id]);
});

test('the description is optional', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('systems.store'), ['name' => 'Payments API'])
        ->assertSessionHasNoErrors();

    expect(System::firstOrFail()->description)->toBeNull();
});

test('the name is required', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('systems.store'), ['name' => ''])
        ->assertSessionHasErrors('name');

    expect(System::count())->toBe(0);
});

test('the name must be unique regardless of case', function () {
    System::factory()->create(['name' => 'API']);

    $this->actingAs(User::factory()->create())
        ->post(route('systems.store'), ['name' => 'api'])
        ->assertSessionHasErrors('name');

    expect(System::count())->toBe(1);
});

test('the database refuses a duplicate name regardless of case', function () {
    System::factory()->create(['name' => 'API']);

    System::factory()->create(['name' => 'api']);
})->throws(UniqueConstraintViolationException::class);
