<?php

use App\Enums\MaintenanceStatus;
use App\Events\Maintenances\MaintenanceUpdated;
use App\Models\Maintenance;
use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->freezeSecond();
    Event::fake([MaintenanceUpdated::class]);
    $this->member = User::factory()->create();
    $this->system = System::factory()->withMember($this->member)->create();
});

test('a scheduled maintenance can be edited and rescheduled', function () {
    $maintenance = Maintenance::factory()->for($this->system)->create();

    $this->actingAs($this->member)->put(route('systems.maintenances.update', [$this->system, $maintenance]), [
        'title' => 'New title',
        'description' => 'New description',
        'scheduled_start' => now()->addDays(2)->toIso8601String(),
        'estimated_end' => now()->addDays(2)->addHour()->toIso8601String(),
    ])->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.maintenances.show', [$this->system, $maintenance]));

    $maintenance->refresh();
    expect($maintenance->title)->toBe('New title')
        ->and($maintenance->description)->toBe('New description')
        ->and($maintenance->scheduled_start->equalTo(now()->addDays(2)))->toBeTrue()
        ->and($maintenance->status)->toBe(MaintenanceStatus::Scheduled);

    Event::assertDispatched(MaintenanceUpdated::class, fn ($event) => $event->maintenance->is($maintenance)
        && $event->changed === ['title', 'description', 'scheduled_start', 'estimated_end']);
});

test('rescheduling to the past is refused', function () {
    $maintenance = Maintenance::factory()->for($this->system)->create();

    $this->actingAs($this->member)->put(route('systems.maintenances.update', [$this->system, $maintenance]), [
        'title' => $maintenance->title,
        'description' => $maintenance->description,
        'scheduled_start' => now()->subHour()->toIso8601String(),
        'estimated_end' => now()->addHour()->toIso8601String(),
    ])->assertSessionHasErrors('scheduled_start');

    Event::assertNotDispatched(MaintenanceUpdated::class);
});

test('a scheduled maintenance whose start passed can still be edited without rescheduling', function () {
    // The scheduler has not started it yet: keeping the same start is not rescheduling.
    $maintenance = Maintenance::factory()->for($this->system)->create([
        'scheduled_start' => now()->subMinutes(5),
        'estimated_end' => now()->addHour(),
    ]);

    $this->actingAs($this->member)->put(route('systems.maintenances.update', [$this->system, $maintenance]), [
        'title' => 'Renamed',
        'description' => $maintenance->description,
        'scheduled_start' => $maintenance->scheduled_start->toIso8601String(),
        'estimated_end' => $maintenance->estimated_end->toIso8601String(),
    ])->assertSessionHasNoErrors();

    expect($maintenance->fresh()->title)->toBe('Renamed');
    Event::assertDispatched(MaintenanceUpdated::class, fn ($event) => $event->changed === ['title']);
});

test('the estimated end must stay after the scheduled start', function () {
    $maintenance = Maintenance::factory()->for($this->system)->create();

    $this->actingAs($this->member)->put(route('systems.maintenances.update', [$this->system, $maintenance]), [
        'title' => $maintenance->title,
        'description' => $maintenance->description,
        'scheduled_start' => $maintenance->scheduled_start->toIso8601String(),
        'estimated_end' => $maintenance->scheduled_start->subMinute()->toIso8601String(),
    ])->assertSessionHasErrors('estimated_end');
});

test('saving without changes raises no event', function () {
    $maintenance = Maintenance::factory()->for($this->system)->create();

    $this->actingAs($this->member)->put(route('systems.maintenances.update', [$this->system, $maintenance]), [
        'title' => $maintenance->title,
        'description' => $maintenance->description,
        'scheduled_start' => $maintenance->scheduled_start->toIso8601String(),
        'estimated_end' => $maintenance->estimated_end->toIso8601String(),
    ])->assertSessionHasNoErrors();

    Event::assertNotDispatched(MaintenanceUpdated::class);
});

test('an in-progress maintenance can update its description and estimated end', function () {
    $maintenance = Maintenance::factory()->for($this->system)->inProgress()->create();

    $this->actingAs($this->member)->put(route('systems.maintenances.update', [$this->system, $maintenance]), [
        'description' => 'Taking longer than expected.',
        'estimated_end' => now()->addHours(3)->toIso8601String(),
    ])->assertSessionHasNoErrors();

    $maintenance->refresh();
    expect($maintenance->description)->toBe('Taking longer than expected.')
        ->and($maintenance->estimated_end->equalTo(now()->addHours(3)))->toBeTrue()
        ->and($maintenance->status)->toBe(MaintenanceStatus::InProgress);

    Event::assertDispatched(MaintenanceUpdated::class, fn ($event) => $event->changed === ['description', 'estimated_end']);
});

test('an in-progress maintenance past its estimated end can extend it to a past or future time after its start', function () {
    $maintenance = Maintenance::factory()->for($this->system)->inProgress()->create([
        'scheduled_start' => now()->subHours(3),
        'estimated_end' => now()->subHour(),
    ]);

    $this->actingAs($this->member)->put(route('systems.maintenances.update', [$this->system, $maintenance]), [
        'description' => $maintenance->description,
        'estimated_end' => now()->addHour()->toIso8601String(),
    ])->assertSessionHasNoErrors();

    $this->put(route('systems.maintenances.update', [$this->system, $maintenance]), [
        'description' => $maintenance->description,
        'estimated_end' => now()->subHours(4)->toIso8601String(),
    ])->assertSessionHasErrors('estimated_end');
});

test('an in-progress maintenance cannot change its title or scheduled start', function (string $field) {
    $maintenance = Maintenance::factory()->for($this->system)->inProgress()->create();

    $this->actingAs($this->member)->put(route('systems.maintenances.update', [$this->system, $maintenance]), [
        'description' => $maintenance->description,
        'estimated_end' => $maintenance->estimated_end->toIso8601String(),
        $field => $field === 'title' ? 'Other' : now()->addDay()->toIso8601String(),
    ])->assertSessionHasErrors($field);

    expect($maintenance->fresh()->title)->toBe($maintenance->title);
})->with(['title', 'scheduled_start']);

test('completed and cancelled maintenances are read-only', function (string $state) {
    $maintenance = Maintenance::factory()->for($this->system)->{$state}()->create();

    $this->actingAs($this->member)
        ->get(route('systems.maintenances.edit', [$this->system, $maintenance]))
        ->assertForbidden();

    $this->put(route('systems.maintenances.update', [$this->system, $maintenance]), [
        'title' => 'Other',
        'description' => 'Other',
        'scheduled_start' => now()->addDay()->toIso8601String(),
        'estimated_end' => now()->addDays(2)->toIso8601String(),
    ])->assertForbidden();

    expect($maintenance->fresh()->title)->not->toBe('Other');
})->with(['completed', 'cancelled']);

test('a non-member cannot edit a maintenance', function () {
    $maintenance = Maintenance::factory()->for($this->system)->create();

    $this->actingAs(User::factory()->create())
        ->put(route('systems.maintenances.update', [$this->system, $maintenance]), [
            'title' => 'Other',
            'description' => 'Other',
            'scheduled_start' => now()->addDay()->toIso8601String(),
            'estimated_end' => now()->addDays(2)->toIso8601String(),
        ])->assertForbidden();

    $this->get(route('systems.maintenances.edit', [$this->system, $maintenance]))->assertForbidden();
});
