<?php

use App\Models\System;
use App\Models\User;

test('a member can edit the name and description', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create(['name' => 'Old']);

    $this->actingAs($member)
        ->get(route('systems.edit', $system))
        ->assertOk();

    $this->actingAs($member)
        ->put(route('systems.update', $system), [
            'name' => 'New',
            'description' => 'Updated.',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.show', $system));

    $system->refresh();

    expect($system->name)->toBe('New')
        ->and($system->description)->toBe('Updated.');
});

test('a member can keep the name or change only its case', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create(['name' => 'api']);

    $this->actingAs($member)
        ->put(route('systems.update', $system), ['name' => 'API'])
        ->assertSessionHasNoErrors();

    expect($system->refresh()->name)->toBe('API');
});

test('renaming to a name that exists regardless of case is refused', function () {
    $member = User::factory()->create();
    System::factory()->create(['name' => 'API']);
    $system = System::factory()->withMember($member)->create(['name' => 'Web']);

    $this->actingAs($member)
        ->put(route('systems.update', $system), ['name' => 'api'])
        ->assertSessionHasErrors('name');

    expect($system->refresh()->name)->toBe('Web');
});

test('the name is required when editing', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create(['name' => 'Web']);

    $this->actingAs($member)
        ->put(route('systems.update', $system), ['name' => ''])
        ->assertSessionHasErrors('name');

    expect($system->refresh()->name)->toBe('Web');
});

test('a non-member cannot edit a system', function () {
    $system = System::factory()->withMember(User::factory()->create())->create(['name' => 'Web']);
    $outsider = User::factory()->create();

    $this->actingAs($outsider)
        ->get(route('systems.edit', $system))
        ->assertForbidden();

    $this->actingAs($outsider)
        ->put(route('systems.update', $system), ['name' => 'Hijacked'])
        ->assertForbidden();

    expect($system->refresh()->name)->toBe('Web');
});
