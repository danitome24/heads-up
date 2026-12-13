<?php

use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('guests cannot subscribe', function () {
    $system = System::factory()->withMember(User::factory()->create())->create();

    $this->post(route('systems.subscription.store', $system))->assertRedirect(route('login'));

    expect(DB::table('subscriptions')->count())->toBe(0);
});

test('a user can subscribe to a system and unsubscribe from it', function () {
    $user = User::factory()->create();
    $system = System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs($user)
        ->post(route('systems.subscription.store', $system))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.show', $system));

    expect($system->hasUserSubscriber($user))->toBeTrue()
        ->and($user->subscriptions()->pluck('systems.id')->all())->toBe([$system->id]);

    $this->actingAs($user)
        ->delete(route('systems.subscription.destroy', $system))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.show', $system));

    expect($system->hasUserSubscriber($user))->toBeFalse();
});

test('subscribing again changes nothing', function () {
    $user = User::factory()->create();
    $system = System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs($user)->post(route('systems.subscription.store', $system));
    $this->actingAs($user)->post(route('systems.subscription.store', $system))->assertSessionHasNoErrors();

    expect(DB::table('subscriptions')->where('system_id', $system->id)->count())->toBe(1);
});

test('unsubscribing when not subscribed changes nothing', function () {
    $user = User::factory()->create();
    $system = System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs($user)
        ->delete(route('systems.subscription.destroy', $system))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.show', $system));

    expect(DB::table('subscriptions')->count())->toBe(0);
});

test('unsubscribing only removes the logged-in user\'s subscription', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $system = System::factory()->withMember(User::factory()->create())->create();
    $system->userSubscribers()->attach([$user->id, $other->id]);

    $this->actingAs($user)->delete(route('systems.subscription.destroy', $system));

    expect($system->hasUserSubscriber($user))->toBeFalse()
        ->and($system->hasUserSubscriber($other))->toBeTrue();
});

test('a member cannot subscribe to their own system', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();

    $this->actingAs($member)
        ->post(route('systems.subscription.store', $system))
        ->assertSessionHasErrors(['subscription' => 'Members are already notified about this system.']);

    expect($system->hasUserSubscriber($member))->toBeFalse();
});

test('subscribing to a system that does not exist is not found', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('systems.subscription.store', 999))
        ->assertNotFound();
});

test('the system page shows whether the user is subscribed', function () {
    $user = User::factory()->create();
    $system = System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs($user)
        ->get(route('systems.show', $system))
        ->assertInertia(fn (Assert $page) => $page->where('isSubscribed', false));

    $system->userSubscribers()->attach($user);

    $this->actingAs($user)
        ->get(route('systems.show', $system))
        ->assertInertia(fn (Assert $page) => $page->where('isSubscribed', true));
});

test('a user can list the systems they are subscribed to', function () {
    $user = User::factory()->create();
    $subscribed = System::factory()->withMember(User::factory()->create())->create(['name' => 'API']);
    System::factory()->withMember(User::factory()->create())->create(['name' => 'Checkout']);
    $subscribed->userSubscribers()->attach($user);

    $this->actingAs($user)
        ->get(route('systems.index', ['filter' => 'subscribed']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filter', 'subscribed')
            ->has('systems', 1)
            ->where('systems.0.name', 'API')
            ->where('systems.0.is_subscribed', true));

    $this->actingAs($user)
        ->get(route('systems.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('systems', 2)
            ->where('systems.0.is_subscribed', true)
            ->where('systems.1.is_subscribed', false));
});
