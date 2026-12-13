<?php

use App\Models\System;
use App\Models\User;
use App\Queries\AudienceReason;
use App\Queries\EventAudience;
use Tests\Fixtures\WhoNeedsToKnowExample;

/**
 * @return array<string, string> user name => reason sentence
 */
function reasonsOn(System $system): array
{
    $names = User::query()->pluck('name', 'id');

    return collect(app(EventAudience::class)->reasons($system))
        ->mapWithKeys(fn (AudienceReason $reason, int $userId) => [$names[$userId] => $reason->sentence()])
        ->sortKeys()
        ->all();
}

test('the spec example gives one reason per user of the audience', function () {
    $example = WhoNeedsToKnowExample::create();

    expect(reasonsOn($example->database))->toBe([
        'Luis' => 'You are a member of Database.',
        'Marta' => 'You are subscribed to API, which is subscribed to Database.',
        'Pere' => 'You are a member of API, which is subscribed to Database.',
    ])->and(reasonsOn($example->api))->toBe([
        'Ana' => 'You are subscribed to Checkout, which is subscribed to API.',
        'Marta' => 'You are subscribed to API.',
        'Pere' => 'You are a member of API.',
    ])->and(reasonsOn($example->checkout))->toBe([
        'Ana' => 'You are subscribed to Checkout.',
        'Marta' => 'You are subscribed to Checkout.',
    ]);
});

test('the reasons cover exactly the audience', function () {
    $example = WhoNeedsToKnowExample::create();
    $audience = app(EventAudience::class);

    foreach ([$example->database, $example->api, $example->checkout] as $system) {
        expect(array_keys($audience->reasons($system)))
            ->toEqualCanonicalizing($audience->get($system)->modelKeys());
    }
});

test('a user reached for several reasons gets the most direct one', function () {
    $user = User::factory()->create(['name' => 'Both']);
    $system = System::factory()->withMember($user)->create(['name' => 'Database']);
    $zeta = System::factory()->withMember($user)->create(['name' => 'Zeta']);
    $alpha = System::factory()->create(['name' => 'Alpha']);
    $zeta->subscribedTo()->attach($system);
    $alpha->subscribedTo()->attach($system);
    $alpha->userSubscribers()->attach($user);

    expect(reasonsOn($system))->toBe(['Both' => 'You are a member of Database.']);

    $system->members()->detach($user);
    $system->members()->attach(User::factory()->create(['name' => 'Other']));

    // A member of a subscribed system before a subscriber of one, whatever the names.
    expect(reasonsOn($system)['Both'])->toBe('You are a member of Zeta, which is subscribed to Database.');
});

test('among subscribed systems, the first by name is given', function () {
    $user = User::factory()->create(['name' => 'Ana']);
    $system = System::factory()->create(['name' => 'Database']);
    foreach (['Zeta', 'Alpha'] as $name) {
        $subscriber = System::factory()->create(['name' => $name]);
        $subscriber->subscribedTo()->attach($system);
        $subscriber->userSubscribers()->attach($user);
    }

    expect(reasonsOn($system))->toBe(['Ana' => 'You are subscribed to Alpha, which is subscribed to Database.']);
});
