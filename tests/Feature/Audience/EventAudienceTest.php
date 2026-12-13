<?php

use App\Models\Incident;
use App\Models\System;
use App\Models\User;
use App\Queries\EventAudience;
use Tests\Fixtures\WhoNeedsToKnowExample;

/**
 * @return list<string>
 */
function audienceOf(System $system): array
{
    return app(EventAudience::class)->get($system)->pluck('name')->sort()->values()->all();
}

test('the spec example yields exactly the expected audiences', function (string $system, array $audience) {
    $example = WhoNeedsToKnowExample::create();

    expect(audienceOf($example->{$system}))->toBe($audience);
})->with([
    'incident on Database' => ['database', ['Luis', 'Marta', 'Pere']],
    'incident on API' => ['api', ['Ana', 'Marta', 'Pere']],
    'incident on Checkout' => ['checkout', ['Ana', 'Marta']],
]);

test('the audience returns each user once, as users', function () {
    $example = WhoNeedsToKnowExample::create();

    $audience = app(EventAudience::class)->get($example->api);

    expect($audience)->toHaveCount(3)
        ->and($audience->every(fn ($user) => $user instanceof User))->toBeTrue()
        ->and($audience->modelKeys())->toBe(collect([$example->pere, $example->ana, $example->marta])->sortBy('id')->pluck('id')->all());
});

test('only one hop: a chain of subscriptions does not reach further', function () {
    $example = WhoNeedsToKnowExample::create();

    expect(audienceOf($example->database))->not->toContain('Ana');
});

test('impact goes to the subscribed systems, never the other way', function () {
    $example = WhoNeedsToKnowExample::create();

    expect(audienceOf($example->checkout))->not->toContain('Luis')->not->toContain('Pere');
});

test('members are in the audience without subscribing', function () {
    $member = User::factory()->create(['name' => 'Member']);
    $system = System::factory()->withMember($member)->create();

    expect(audienceOf($system))->toBe(['Member']);
});

test('a user reached for several reasons is in the audience once', function () {
    $both = User::factory()->create(['name' => 'Both']);
    $database = System::factory()->withMember($both)->create();
    $api = System::factory()->create();
    $api->subscribedTo()->attach($database);
    $api->userSubscribers()->attach($both);

    expect(audienceOf($database))->toBe(['Both']);
});

test('two systems subscribed to each other reach both teams, once, without looping', function () {
    $alice = User::factory()->create(['name' => 'Alice']);
    $bob = User::factory()->create(['name' => 'Bob']);
    $carol = User::factory()->create(['name' => 'Carol']);
    $a = System::factory()->withMember($alice)->create();
    $b = System::factory()->withMember($bob)->create();
    $c = System::factory()->withMember($carol)->create();
    $a->subscribedTo()->attach($b);
    $b->subscribedTo()->attach($a);
    $c->subscribedTo()->attach($a);

    expect(audienceOf($a))->toBe(['Alice', 'Bob', 'Carol'])
        ->and(audienceOf($b))->toBe(['Alice', 'Bob']);
});

test('the author is not excluded', function () {
    $author = User::factory()->create(['name' => 'Author']);
    $system = System::factory()->withMember($author)->create();
    $incident = Incident::factory()->for($system)->for($author, 'author')->create();

    expect(audienceOf($incident->system))->toContain('Author');
});

test('users with no relation to the system are left out', function () {
    $example = WhoNeedsToKnowExample::create();
    $other = System::factory()->withMember(User::factory()->create(['name' => 'Outsider']))->create();
    $other->userSubscribers()->attach(User::factory()->create(['name' => 'Stranger']));

    expect(audienceOf($example->database))->toBe(['Luis', 'Marta', 'Pere']);
});

test('a system nobody is subscribed to reaches only its members', function () {
    $system = System::factory()->withMember(User::factory()->create(['name' => 'Solo']))->create();
    System::factory()->create()->userSubscribers()->attach(User::factory()->create());

    expect(audienceOf($system))->toBe(['Solo']);
});

test('the audience is calculated at each event from the current members and subscriptions', function () {
    $example = WhoNeedsToKnowExample::create();
    expect(audienceOf($example->database))->toBe(['Luis', 'Marta', 'Pere']);

    $example->checkout->subscribedTo()->attach($example->database);
    $example->api->userSubscribers()->detach($example->marta);
    $example->database->members()->attach(User::factory()->create(['name' => 'Nora']));

    expect(audienceOf($example->database))->toBe(['Ana', 'Luis', 'Marta', 'Nora', 'Pere']);

    $example->checkout->subscribedTo()->detach($example->database);
    $example->api->subscribedTo()->detach($example->database);

    expect(audienceOf($example->database))->toBe(['Luis', 'Nora']);
});
