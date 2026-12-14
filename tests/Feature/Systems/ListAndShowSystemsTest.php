<?php

use App\Models\System;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $this->get(route('systems.index'))->assertRedirect(route('login'));
});

test('any logged-in user can list systems', function () {
    System::factory()->withMember(User::factory()->create())->create(['name' => 'Payments API']);

    $this->actingAs(User::factory()->create())
        ->get(route('systems.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('systems/index')
            ->has('systems', 1)
            ->where('systems.0.name', 'Payments API')
            ->where('systems.0.members_count', 1)
            ->where('systems.0.status', 'operational'));
});

test('any logged-in user can see a system and its members', function () {
    $member = User::factory()->create(['name' => 'Ada']);
    $system = System::factory()->withMember($member)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('systems.show', $system))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('systems/show')
            ->where('system.id', $system->id)
            ->has('members', 1)
            ->where('members.0.name', 'Ada')
            ->where('canManage', false));
});

test('members see that they can manage the system', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();

    $this->actingAs($member)
        ->get(route('systems.show', $system))
        ->assertInertia(fn (Assert $page) => $page->where('canManage', true));
});
