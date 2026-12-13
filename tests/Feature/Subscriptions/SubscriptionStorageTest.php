<?php

use App\Actions\Users\DeleteAccount;
use App\Models\System;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function subscriptionRow(array $attributes): array
{
    return $attributes + [
        'subscriber_user_id' => null,
        'subscriber_system_id' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ];
}

test('the database requires exactly one subscriber', function (bool $user, bool $system) {
    $target = System::factory()->create();

    DB::table('subscriptions')->insert(subscriptionRow([
        'system_id' => $target->id,
        'subscriber_user_id' => $user ? User::factory()->create()->id : null,
        'subscriber_system_id' => $system ? System::factory()->create()->id : null,
    ]));
})->with([
    'none' => [false, false],
    'both' => [true, true],
])->throws(QueryException::class);

test('the database refuses a self-subscription', function () {
    $system = System::factory()->create();

    DB::table('subscriptions')->insert(subscriptionRow([
        'system_id' => $system->id,
        'subscriber_system_id' => $system->id,
    ]));
})->throws(QueryException::class);

test('the database refuses duplicate subscriptions', function (string $column) {
    $target = System::factory()->create();
    $subscriber = $column === 'subscriber_user_id' ? User::factory()->create() : System::factory()->create();
    $row = subscriptionRow(['system_id' => $target->id, $column => $subscriber->id]);

    DB::table('subscriptions')->insert($row);
    DB::table('subscriptions')->insert($row);
})->with(['subscriber_user_id', 'subscriber_system_id'])->throws(QueryException::class);

test('removing a system removes its subscriptions both ways', function () {
    $member = User::factory()->create();
    $api = System::factory()->withMember($member)->create(['name' => 'API']);
    $checkout = System::factory()->create();
    $database = System::factory()->create();
    $other = System::factory()->create();
    $checkout->subscribedTo()->attach($api);
    $api->subscribedTo()->attach($database);
    $api->userSubscribers()->attach(User::factory()->create());
    $checkout->subscribedTo()->attach($other);

    $this->actingAs($member)
        ->delete(route('systems.destroy', $api), ['confirmation' => 'API'])
        ->assertSessionHasNoErrors();

    expect(DB::table('subscriptions')->count())->toBe(1)
        ->and($checkout->subscribedTo()->pluck('systems.id')->all())->toBe([$other->id]);
});

test('removing a user removes their subscriptions', function () {
    $user = User::factory()->create();
    $system = System::factory()->withMember(User::factory()->create())->create();
    $system->userSubscribers()->attach($user);

    app(DeleteAccount::class)->handle($user);

    expect(DB::table('subscriptions')->count())->toBe(0);
});
