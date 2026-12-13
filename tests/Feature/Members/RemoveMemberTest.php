<?php

use App\Models\System;
use App\Models\User;

test('a member can remove another member', function () {
    $member = User::factory()->create();
    $other = User::factory()->create();
    $system = System::factory()->withMember($member)->withMember($other)->create();

    $this->actingAs($member)
        ->delete(route('systems.members.destroy', [$system, $other]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.show', $system));

    expect($system->hasMember($other))->toBeFalse()
        ->and($system->hasMember($member))->toBeTrue()
        ->and($other->fresh())->not->toBeNull();
});

test('a non-member cannot remove members', function () {
    $member = User::factory()->create();
    $other = User::factory()->create();
    $system = System::factory()->withMember($member)->withMember($other)->create();

    $this->actingAs(User::factory()->create())
        ->delete(route('systems.members.destroy', [$system, $other]))
        ->assertForbidden();

    expect($system->members()->count())->toBe(2);
});

test('the last member cannot be removed', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();

    $this->actingAs($member)
        ->from(route('systems.show', $system))
        ->delete(route('systems.members.destroy', [$system, $member]))
        ->assertSessionHasErrors(['member' => 'A system needs at least one member. Add another member or remove the system first.'])
        ->assertRedirect(route('systems.show', $system));

    expect($system->hasMember($member))->toBeTrue();
});

test('removing a user who is not a member is not found', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->withMember(User::factory()->create())->create();

    $this->actingAs($member)
        ->delete(route('systems.members.destroy', [$system, User::factory()->create()]))
        ->assertNotFound();

    expect($system->members()->count())->toBe(2);
});
