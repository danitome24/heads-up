<?php

use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('a member can subscribe their system to another system and remove it', function () {
    $member = User::factory()->create();
    $checkout = System::factory()->withMember($member)->create();
    $api = System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs($member)
        ->post(route('systems.subscriptions.store', [$checkout, $api]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.show', $checkout));

    expect($checkout->subscribedTo()->pluck('systems.id')->all())->toBe([$api->id])
        ->and($api->systemSubscribers()->pluck('systems.id')->all())->toBe([$checkout->id]);

    $this->actingAs($member)
        ->delete(route('systems.subscriptions.destroy', [$checkout, $api]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.show', $checkout));

    expect($checkout->subscribedTo()->count())->toBe(0);
});

test('a system cannot subscribe to itself', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();

    $this->actingAs($member)
        ->post(route('systems.subscriptions.store', [$system, $system]))
        ->assertSessionHasErrors(['system' => 'A system cannot subscribe to itself.']);

    expect(DB::table('subscriptions')->count())->toBe(0);
});

test('only members of the subscribing system manage its subscriptions', function () {
    $checkout = System::factory()->withMember(User::factory()->create())->create();
    $apiMember = User::factory()->create();
    $api = System::factory()->withMember($apiMember)->create();

    // A member of the system subscribed to is not a member of the subscribing system.
    $this->actingAs($apiMember)
        ->post(route('systems.subscriptions.store', [$checkout, $api]))
        ->assertForbidden();

    expect(DB::table('subscriptions')->count())->toBe(0);

    $checkout->subscribedTo()->attach($api);

    $this->actingAs($apiMember)
        ->delete(route('systems.subscriptions.destroy', [$checkout, $api]))
        ->assertForbidden();

    expect($checkout->subscribedTo()->count())->toBe(1);
});

test('subscribing a system again changes nothing', function () {
    $member = User::factory()->create();
    $checkout = System::factory()->withMember($member)->create();
    $api = System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs($member)->post(route('systems.subscriptions.store', [$checkout, $api]));
    $this->actingAs($member)->post(route('systems.subscriptions.store', [$checkout, $api]))->assertSessionHasNoErrors();

    expect(DB::table('subscriptions')->count())->toBe(1);
});

test('removing a subscription that does not exist changes nothing', function () {
    $member = User::factory()->create();
    $checkout = System::factory()->withMember($member)->create();
    $api = System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs($member)
        ->delete(route('systems.subscriptions.destroy', [$checkout, $api]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.show', $checkout));
});

test('two systems can be subscribed to each other', function () {
    $member = User::factory()->create();
    $a = System::factory()->withMember($member)->create();
    $b = System::factory()->withMember($member)->create();

    $this->actingAs($member)->post(route('systems.subscriptions.store', [$a, $b]))->assertSessionHasNoErrors();
    $this->actingAs($member)->post(route('systems.subscriptions.store', [$b, $a]))->assertSessionHasNoErrors();

    expect($a->subscribedTo()->pluck('systems.id')->all())->toBe([$b->id])
        ->and($b->subscribedTo()->pluck('systems.id')->all())->toBe([$a->id]);
});

test('subscribing to a system that does not exist is not found', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();

    $this->actingAs($member)
        ->post(route('systems.subscriptions.store', [$system, 999]))
        ->assertNotFound();
});

test('the system page shows the systems it is subscribed to and its subscribers', function () {
    $api = System::factory()->withMember(User::factory()->create())->create(['name' => 'API']);
    $checkout = System::factory()->withMember(User::factory()->create())->create(['name' => 'Checkout']);
    $database = System::factory()->withMember(User::factory()->create())->create(['name' => 'Database']);
    $checkout->subscribedTo()->attach($api);
    $api->subscribedTo()->attach($database);

    $this->actingAs(User::factory()->create())
        ->get(route('systems.show', $api))
        ->assertInertia(fn (Assert $page) => $page
            ->where('subscribedTo', [['id' => $database->id, 'name' => 'Database']])
            ->where('subscribers', [['id' => $checkout->id, 'name' => 'Checkout']])
            ->where('canManageSubscriptions', false)
            ->where('subscribableSystems', []));
});

test('members are offered the other systems not subscribed to yet', function () {
    $member = User::factory()->create();
    $api = System::factory()->withMember($member)->create(['name' => 'API']);
    $checkout = System::factory()->withMember(User::factory()->create())->create(['name' => 'Checkout']);
    $database = System::factory()->withMember(User::factory()->create())->create(['name' => 'Database']);
    $api->subscribedTo()->attach($database);

    $this->actingAs($member)
        ->get(route('systems.show', $api))
        ->assertInertia(fn (Assert $page) => $page
            ->where('canManageSubscriptions', true)
            ->where('subscribableSystems', [['id' => $checkout->id, 'name' => 'Checkout']]));
});
