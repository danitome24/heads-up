<?php

use App\Enums\SystemStatus;
use App\Models\Incident;
use App\Models\Maintenance;
use App\Models\System;
use App\Models\User;

function systemWithMember(): System
{
    return System::factory()->withMember(User::factory()->create())->create();
}

test('a system with nothing going on is operational', function () {
    $system = systemWithMember();
    Incident::factory()->for($system)->resolved()->create();
    Maintenance::factory()->for($system)->scheduled()->create();
    Maintenance::factory()->for($system)->completed()->create();

    expect($system->status())->toBe(SystemStatus::Operational);
});

test('a system with an in-progress maintenance is under maintenance', function () {
    $system = systemWithMember();
    Maintenance::factory()->for($system)->inProgress()->create();

    expect($system->status())->toBe(SystemStatus::UnderMaintenance);
});

test('a system with an open incident has an incident', function () {
    $system = systemWithMember();
    Incident::factory()->for($system)->create();

    expect($system->status())->toBe(SystemStatus::Incident);
});

test('an open incident wins over an in-progress maintenance', function () {
    $system = systemWithMember();
    Incident::factory()->for($system)->create();
    Maintenance::factory()->for($system)->inProgress()->create();

    expect($system->status())->toBe(SystemStatus::Incident);
});

test('the status loaded for a list matches the status of each system', function () {
    $operational = systemWithMember();
    $maintained = systemWithMember();
    Maintenance::factory()->for($maintained)->inProgress()->create();
    $broken = systemWithMember();
    Incident::factory()->for($broken)->create();

    $statuses = System::query()->withStatus()->get()
        ->mapWithKeys(fn (System $system) => [$system->id => $system->status()]);

    expect($statuses[$operational->id])->toBe(SystemStatus::Operational)
        ->and($statuses[$maintained->id])->toBe(SystemStatus::UnderMaintenance)
        ->and($statuses[$broken->id])->toBe(SystemStatus::Incident);
});
