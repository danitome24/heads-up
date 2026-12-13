<?php

use App\Models\System;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the systems list shows the systems the user is a member of first, marked', function () {
    $user = User::factory()->create();
    System::factory()->withMember(User::factory()->create())->create(['name' => 'Checkout']);
    System::factory()->withMember($user)->create(['name' => 'Payments API']);
    System::factory()->withMember(User::factory()->create())->create(['name' => 'Accounts']);

    $this->actingAs($user)
        ->get(route('systems.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('systems/index')
            ->has('systems', 3)
            ->where('systems.0.name', 'Payments API')
            ->where('systems.0.is_member', true)
            ->where('systems.1.name', 'Accounts')
            ->where('systems.1.is_member', false)
            ->where('systems.2.name', 'Checkout')
            ->where('systems.2.is_member', false));
});

test('the systems list has no "mine" filter any more', function () {
    $user = User::factory()->create();
    System::factory()->withMember($user)->create(['name' => 'Payments API']);
    System::factory()->withMember(User::factory()->create())->create(['name' => 'Checkout']);

    $this->actingAs($user)
        ->get(route('systems.index', ['filter' => 'mine']))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('filter')
            ->has('systems', 2));
});
