<?php

namespace Tests\Fixtures;

use App\Models\System;
use App\Models\User;

/**
 * The example of docs/specs/who-needs-to-know.md, exactly as written:
 * - API is subscribed to Database. Checkout is subscribed to API.
 * - Luis is a member of Database. Pere is a member of API.
 * - Ana is subscribed to Checkout. Marta is subscribed to API and to Checkout.
 *
 * Checkout has no member, as in the spec, so its audiences match the spec's table.
 */
final class WhoNeedsToKnowExample
{
    private function __construct(
        public readonly System $database,
        public readonly System $api,
        public readonly System $checkout,
        public readonly User $luis,
        public readonly User $pere,
        public readonly User $ana,
        public readonly User $marta,
    ) {}

    public static function create(): self
    {
        $luis = User::factory()->create(['name' => 'Luis']);
        $pere = User::factory()->create(['name' => 'Pere']);
        $ana = User::factory()->create(['name' => 'Ana']);
        $marta = User::factory()->create(['name' => 'Marta']);

        $database = System::factory()->withMember($luis)->create(['name' => 'Database']);
        $api = System::factory()->withMember($pere)->create(['name' => 'API']);
        $checkout = System::factory()->create(['name' => 'Checkout']);

        $api->subscribedTo()->attach($database);
        $checkout->subscribedTo()->attach($api);

        $checkout->userSubscribers()->attach($ana);
        $api->userSubscribers()->attach($marta);
        $checkout->userSubscribers()->attach($marta);

        return new self($database, $api, $checkout, $luis, $pere, $ana, $marta);
    }
}
