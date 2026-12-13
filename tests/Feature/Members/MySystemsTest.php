<?php

use App\Models\System;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('a user can list only the systems they are a member of', function () {
    $user = User::factory()->create();
    System::factory()->withMember($user)->create(['name' => 'Payments API']);
    System::factory()->withMember(User::factory()->create())->create(['name' => 'Checkout']);

    $this->actingAs($user)
        ->get(route('systems.index', ['filter' => 'mine']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('systems/index')
            ->where('filter', 'mine')
            ->has('systems', 1)
            ->where('systems.0.name', 'Payments API')
            ->where('systems.0.is_member', true));
});

test('the full list marks the systems the user is a member of', function () {
    $user = User::factory()->create();
    System::factory()->withMember($user)->create(['name' => 'Payments API']);
    System::factory()->withMember(User::factory()->create())->create(['name' => 'Checkout']);

    $this->actingAs($user)
        ->get(route('systems.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filter', 'all')
            ->has('systems', 2)
            ->where('systems.0.name', 'Checkout')
            ->where('systems.0.is_member', false)
            ->where('systems.1.name', 'Payments API')
            ->where('systems.1.is_member', true));
});
