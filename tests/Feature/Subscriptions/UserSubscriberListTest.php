<?php

use App\Models\System;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Any logged-in user sees a system's user subscribers, by name and email, like its members.
 */
dataset('viewers', [
    'a member' => 'member',
    'a subscriber' => 'subscriber',
    'another user' => 'other',
]);

test('the system page lists its user subscribers to any logged-in user', function (string $viewer) {
    $member = User::factory()->create(['name' => 'Mia']);
    $grace = User::factory()->create(['name' => 'Grace', 'email' => 'grace@example.com']);
    $ada = User::factory()->create(['name' => 'Ada', 'email' => 'ada@example.com']);
    $other = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    $system->userSubscribers()->attach([$grace->id, $ada->id]);

    $viewers = ['member' => $member, 'subscriber' => $grace, 'other' => $other];

    $this->actingAs($viewers[$viewer])
        ->get(route('systems.show', $system))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('userSubscribers', 2)
            ->has('userSubscribers.0', fn (Assert $subscriber) => $subscriber
                ->where('id', $ada->id)
                ->where('name', 'Ada')
                ->where('email', 'ada@example.com'))
            ->has('userSubscribers.1', fn (Assert $subscriber) => $subscriber
                ->where('id', $grace->id)
                ->where('name', 'Grace')
                ->where('email', 'grace@example.com')));
})->with('viewers');

test('the list is empty when no user is subscribed', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();

    $this->actingAs($member)
        ->get(route('systems.show', $system))
        ->assertInertia(fn (Assert $page) => $page->has('userSubscribers', 0));
});

test('subscribing and unsubscribing update the list', function () {
    $user = User::factory()->create();
    $system = System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs($user)->post(route('systems.subscription.store', $system));

    $this->actingAs($user)
        ->get(route('systems.show', $system))
        ->assertInertia(fn (Assert $page) => $page
            ->has('userSubscribers', 1)
            ->where('userSubscribers.0.id', $user->id));

    $this->actingAs($user)->delete(route('systems.subscription.destroy', $system));

    $this->actingAs($user)
        ->get(route('systems.show', $system))
        ->assertInertia(fn (Assert $page) => $page->has('userSubscribers', 0));
});

test('a subscriber who becomes a member leaves the list', function () {
    $member = User::factory()->create();
    $user = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    $system->userSubscribers()->attach($user);

    $this->actingAs($member)->post(route('systems.members.store', $system), ['email' => $user->email]);

    $this->actingAs($member)
        ->get(route('systems.show', $system))
        ->assertInertia(fn (Assert $page) => $page
            ->has('userSubscribers', 0)
            ->has('members', 2));
});
