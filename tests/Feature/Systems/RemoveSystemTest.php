<?php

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
