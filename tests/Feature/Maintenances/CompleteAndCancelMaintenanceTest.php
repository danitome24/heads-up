<?php

use App\Enums\MaintenanceStatus;
use App\Events\Maintenances\MaintenanceCancelled;
use App\Events\Maintenances\MaintenanceCompleted;
use App\Models\Maintenance;
use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->freezeSecond();
    Event::fake([MaintenanceCompleted::class, MaintenanceCancelled::class]);
    $this->member = User::factory()->create();
    $this->system = System::factory()->withMember($this->member)->create();
});

test('a member cancels a scheduled maintenance', function () {
    $maintenance = Maintenance::factory()->for($this->system)->create();

    $this->actingAs($this->member)
        ->post(route('systems.maintenances.cancel', [$this->system, $maintenance]))
        ->assertRedirect(route('systems.maintenances.show', [$this->system, $maintenance]));

    $maintenance->refresh();
    expect($maintenance->status)->toBe(MaintenanceStatus::Cancelled)
        ->and($maintenance->cancelled_at?->equalTo(now()))->toBeTrue();
    Event::assertDispatched(MaintenanceCancelled::class, fn ($event) => $event->maintenance->is($maintenance));
});

test('only a scheduled maintenance can be cancelled', function (string $state) {
    $maintenance = Maintenance::factory()->for($this->system)->{$state}()->create();

    $this->actingAs($this->member)
        ->post(route('systems.maintenances.cancel', [$this->system, $maintenance]))
        ->assertForbidden();

    expect($maintenance->fresh()->status)->toBe($maintenance->status);
    Event::assertNotDispatched(MaintenanceCancelled::class);
})->with(['inProgress', 'completed', 'cancelled']);

test('a member completes an in-progress maintenance, before or after its estimated end', function (int $minutesToEnd) {
    $maintenance = Maintenance::factory()->for($this->system)->inProgress()->create([
        'scheduled_start' => now()->subHours(2),
        'estimated_end' => now()->addMinutes($minutesToEnd),
    ]);

    $this->actingAs($this->member)
        ->post(route('systems.maintenances.complete', [$this->system, $maintenance]))
        ->assertRedirect(route('systems.maintenances.show', [$this->system, $maintenance]));

    $maintenance->refresh();
    expect($maintenance->status)->toBe(MaintenanceStatus::Completed)
        ->and($maintenance->completed_at?->equalTo(now()))->toBeTrue();
    Event::assertDispatched(MaintenanceCompleted::class, fn ($event) => $event->maintenance->is($maintenance));
})->with(['before the estimated end' => [30], 'after the estimated end' => [-30]]);

test('only an in-progress maintenance can be completed', function (string $state) {
    $maintenance = Maintenance::factory()->for($this->system)->{$state}()->create();

    $this->actingAs($this->member)
        ->post(route('systems.maintenances.complete', [$this->system, $maintenance]))
        ->assertForbidden();

    Event::assertNotDispatched(MaintenanceCompleted::class);
})->with(['completed', 'cancelled']);

test('a scheduled maintenance cannot be completed', function () {
    $maintenance = Maintenance::factory()->for($this->system)->create();

    $this->actingAs($this->member)
        ->post(route('systems.maintenances.complete', [$this->system, $maintenance]))
        ->assertForbidden();
});

test('a non-member cannot cancel or complete a maintenance', function () {
    $scheduled = Maintenance::factory()->for($this->system)->create();
    $inProgress = Maintenance::factory()->for($this->system)->inProgress()->create();

    $this->actingAs(User::factory()->create());
    $this->post(route('systems.maintenances.cancel', [$this->system, $scheduled]))->assertForbidden();
    $this->post(route('systems.maintenances.complete', [$this->system, $inProgress]))->assertForbidden();

    expect($scheduled->fresh()->status)->toBe(MaintenanceStatus::Scheduled)
        ->and($inProgress->fresh()->status)->toBe(MaintenanceStatus::InProgress);
});
