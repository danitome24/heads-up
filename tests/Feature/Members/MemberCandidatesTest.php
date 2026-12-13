<?php

use App\Models\System;
use App\Models\User;

test('a member gets registered users matching the email or name, excluding members', function () {
    $member = User::factory()->create(['email' => 'ada.member@example.com']);
    $system = System::factory()->withMember($member)->create();
    User::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.com']);
    User::factory()->create(['name' => 'Grace', 'email' => 'grace@example.com']);
    User::factory()->create(['name' => 'Adam', 'email' => 'other@example.com']);

    $this->actingAs($member)
        ->getJson(route('systems.members.candidates', [$system, 'q' => 'ADA']))
        ->assertOk()
        ->assertExactJson([
            ['id' => User::where('email', 'ada@example.com')->value('id'), 'name' => 'Ada Lovelace', 'email' => 'ada@example.com'],
            ['id' => User::where('email', 'other@example.com')->value('id'), 'name' => 'Adam', 'email' => 'other@example.com'],
        ]);
});

test('a short term returns no candidates', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    User::factory()->create(['email' => 'ada@example.com']);

    $this->actingAs($member)
        ->getJson(route('systems.members.candidates', [$system, 'q' => 'a']))
        ->assertOk()
        ->assertExactJson([]);
});

test('wildcards in the term are matched literally', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    User::factory()->create(['email' => 'ada@example.com']);

    $this->actingAs($member)
        ->getJson(route('systems.members.candidates', [$system, 'q' => '%%']))
        ->assertOk()
        ->assertExactJson([]);
});

test('at most five candidates are returned', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    User::factory()->count(7)->sequence(fn ($sequence) => ['email' => "dev{$sequence->index}@example.com"])->create();

    $this->actingAs($member)
        ->getJson(route('systems.members.candidates', [$system, 'q' => 'dev']))
        ->assertOk()
        ->assertJsonCount(5);
});

test('a non-member cannot search candidates', function () {
    $system = System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs(User::factory()->create())
        ->getJson(route('systems.members.candidates', [$system, 'q' => 'example']))
        ->assertForbidden();
});
