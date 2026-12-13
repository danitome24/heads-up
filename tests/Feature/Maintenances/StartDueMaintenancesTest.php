<?php

use App\Actions\Maintenances\CancelMaintenance;
use App\Actions\Maintenances\UpdateMaintenance;
use App\Enums\MaintenanceStatus;
use App\Events\Maintenances\MaintenanceStarted;
use App\Models\Maintenance;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->freezeSecond();
    Event::fake([MaintenanceStarted::class]);
});

test('the scheduler starts a maintenance at its scheduled start', function () {
    $maintenance = Maintenance::factory()->create([
        'scheduled_start' => now()->addMinute(),
        'estimated_end' => now()->addHour(),
    ]);

    $this->artisan('app:start-due-maintenances')->assertSuccessful();
    expect($maintenance->fresh()->status)->toBe(MaintenanceStatus::Scheduled);

    $this->travel(1)->minute();
    $this->artisan('app:start-due-maintenances')->assertSuccessful();

    $maintenance->refresh();
    expect($maintenance->status)->toBe(MaintenanceStatus::InProgress)
        ->and($maintenance->started_at?->equalTo(now()))->toBeTrue();
    Event::assertDispatchedTimes(MaintenanceStarted::class, 1);
    Event::assertDispatched(MaintenanceStarted::class, fn ($event) => $event->maintenance->is($maintenance));
});

test('maintenances missed while the scheduler was down start when it runs again', function () {
    $missed = Maintenance::factory()->count(2)->create([
        'scheduled_start' => now()->subHours(3),
        'estimated_end' => now()->subHour(),
    ]);
    $future = Maintenance::factory()->create();

    $this->artisan('app:start-due-maintenances')->assertSuccessful();

    expect($missed->map->fresh()->pluck('status')->all())->toBe([MaintenanceStatus::InProgress, MaintenanceStatus::InProgress])
        ->and($future->fresh()->status)->toBe(MaintenanceStatus::Scheduled);
    Event::assertDispatchedTimes(MaintenanceStarted::class, 2);
});

test('started, completed and cancelled maintenances are left alone', function () {
    $inProgress = Maintenance::factory()->inProgress()->create();
    Maintenance::factory()->completed()->create();
    Maintenance::factory()->cancelled()->create(['scheduled_start' => now()->subHour(), 'estimated_end' => now()->addHour()]);
    $startedAt = $inProgress->started_at;

    $this->artisan('app:start-due-maintenances')->assertSuccessful();
    $this->artisan('app:start-due-maintenances')->assertSuccessful();

    expect($inProgress->fresh()->started_at->equalTo($startedAt))->toBeTrue();
    Event::assertNotDispatched(MaintenanceStarted::class);
});

test('a maintenance that started meanwhile can no longer be cancelled or retitled', function () {
    $maintenance = Maintenance::factory()->create(['scheduled_start' => now()->subMinute(), 'estimated_end' => now()->addHour()]);
    $stale = $maintenance->replicate();
    $stale->id = $maintenance->id;
    $stale->exists = true;

    $this->artisan('app:start-due-maintenances')->assertSuccessful();

    expect(fn () => app(CancelMaintenance::class)->handle($stale))->toThrow(ValidationException::class)
        ->and(fn () => app(UpdateMaintenance::class)->handle($stale, ['title' => 'Other']))->toThrow(ValidationException::class)
        ->and($maintenance->fresh()->status)->toBe(MaintenanceStatus::InProgress)
        ->and($maintenance->fresh()->title)->not->toBe('Other');
});

test('the start command is scheduled every minute', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) $event->command, 'app:start-due-maintenances'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *');
});
