<?php

use App\Models\System;
use App\Models\User;

test('a member can leave a system', function () {
    $member = User::factory()->create();
    $other = User::factory()->create();
    $system = System::factory()->withMember($member)->withMember($other)->create();

    $this->actingAs($member)
        ->delete(route('systems.members.destroy', [$system, $member]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.index'));

    expect($system->hasMember($member))->toBeFalse()
        ->and($system->hasMember($other))->toBeTrue();
});

test('the last member cannot leave', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();

    $this->actingAs($member)
        ->delete(route('systems.members.destroy', [$system, $member]))
        ->assertSessionHasErrors('member');

    expect($system->hasMember($member))->toBeTrue();
});

test('after leaving, the user can no longer manage members', function () {
    $member = User::factory()->create();
    $other = User::factory()->create();
    $system = System::factory()->withMember($member)->withMember($other)->create();

    $this->actingAs($member)->delete(route('systems.members.destroy', [$system, $member]));

    $this->actingAs($member)
        ->post(route('systems.members.store', $system), ['email' => $member->email])
        ->assertForbidden();
});

test('a member who leaves is not subscribed automatically', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->withMember(User::factory()->create())->create();

    $this->actingAs($member)
        ->delete(route('systems.members.destroy', [$system, $member]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.index'));

    expect($system->hasMember($member))->toBeFalse()
        ->and($system->hasUserSubscriber($member))->toBeFalse();
});
