<?php

use App\Enums\MaintenanceStatus;
use App\Events\Maintenances\MaintenancePublished;
use App\Models\Maintenance;
use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->freezeSecond();
});

function maintenanceInput(array $overrides = []): array
{
    return [
        'title' => 'Database upgrade',
        'description' => 'Upgrading Postgres.',
        'scheduled_start' => now()->addDay()->toIso8601String(),
        'estimated_end' => now()->addDay()->addHours(4)->toIso8601String(),
        ...$overrides,
    ];
}

test('a member publishes a scheduled maintenance', function () {
    Event::fake([MaintenancePublished::class]);
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();

    $response = $this->actingAs($member)
        ->post(route('systems.maintenances.store', $system), maintenanceInput());

    $maintenance = Maintenance::query()->sole();
    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('systems.maintenances.show', [$system, $maintenance]));

    expect($maintenance->system_id)->toBe($system->id)
        ->and($maintenance->status)->toBe(MaintenanceStatus::Scheduled)
        ->and($maintenance->title)->toBe('Database upgrade')
        ->and($maintenance->scheduled_start->equalTo(now()->addDay()))->toBeTrue()
        ->and($maintenance->estimated_end->equalTo(now()->addDay()->addHours(4)))->toBeTrue();

    Event::assertDispatched(MaintenancePublished::class, fn ($event) => $event->maintenance->is($maintenance));
});

test('dates with an offset are stored as the same instant', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    $start = now()->addDay()->startOfHour();

    $this->actingAs($member)->post(route('systems.maintenances.store', $system), maintenanceInput([
        'scheduled_start' => $start->setTimezone('Europe/Madrid')->toIso8601String(),
        'estimated_end' => $start->addHours(2)->setTimezone('America/New_York')->toIso8601String(),
    ]))->assertSessionHasNoErrors();

    $maintenance = Maintenance::query()->sole();
    expect($maintenance->scheduled_start->equalTo($start))->toBeTrue()
        ->and($maintenance->estimated_end->equalTo($start->addHours(2)))->toBeTrue();
});

test('a non-member cannot publish a maintenance', function () {
    $system = System::factory()->withMember(User::factory()->create())->create();

    $this->actingAs(User::factory()->create())
        ->post(route('systems.maintenances.store', $system), maintenanceInput())
        ->assertForbidden();

    $this->get(route('systems.maintenances.create', $system))->assertForbidden();

    expect(Maintenance::query()->count())->toBe(0);
});

test('publishing validates the input', function (array $input, string $field) {
    Event::fake([MaintenancePublished::class]);
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();

    $this->actingAs($member)
        ->post(route('systems.maintenances.store', $system), maintenanceInput($input))
        ->assertSessionHasErrors($field);

    expect(Maintenance::query()->count())->toBe(0);
    Event::assertNotDispatched(MaintenancePublished::class);
})->with([
    'missing title' => [['title' => ''], 'title'],
    'missing description' => [['description' => ''], 'description'],
    'start in the past' => [fn () => ['scheduled_start' => now()->subMinute()->toIso8601String()], 'scheduled_start'],
    'start now' => [fn () => ['scheduled_start' => now()->toIso8601String()], 'scheduled_start'],
    'end before start' => [fn () => ['estimated_end' => now()->addHours(2)->toIso8601String()], 'estimated_end'],
    'end equal to start' => [fn () => ['estimated_end' => now()->addDay()->toIso8601String()], 'estimated_end'],
    'not a date' => [['scheduled_start' => 'tomorrow-ish'], 'scheduled_start'],
]);

test('maintenances on the same system may overlap', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    Maintenance::factory()->for($system)->create([
        'scheduled_start' => now()->addDay(),
        'estimated_end' => now()->addDay()->addHours(4),
    ]);
    Maintenance::factory()->for($system)->inProgress()->create();

    $this->actingAs($member)
        ->post(route('systems.maintenances.store', $system), maintenanceInput())
        ->assertSessionHasNoErrors();

    expect($system->maintenances()->count())->toBe(3);
});

test('anyone logged in can see a maintenance; only members get the actions', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    $maintenance = Maintenance::factory()->for($system)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('systems.maintenances.show', [$system, $maintenance]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('maintenances/show')
            ->where('maintenance.id', $maintenance->id)
            ->where('can', ['update' => false, 'cancel' => false, 'complete' => false]));

    $this->actingAs($member)
        ->get(route('systems.maintenances.show', [$system, $maintenance]))
        ->assertInertia(fn ($page) => $page->where('can', ['update' => true, 'cancel' => true, 'complete' => false]));
});

test('a maintenance is only reachable under its own system', function () {
    $member = User::factory()->create();
    $system = System::factory()->withMember($member)->create();
    $other = System::factory()->withMember($member)->create();
    $maintenance = Maintenance::factory()->for($other)->create();

    $this->actingAs($member)
        ->get(route('systems.maintenances.show', [$system, $maintenance]))
        ->assertNotFound();
    $this->post(route('systems.maintenances.cancel', [$system, $maintenance]))
        ->assertNotFound();
});

test('the system page lists its maintenances', function () {
    $system = System::factory()->withMember(User::factory()->create())->create();
    Maintenance::factory()->for($system)->create();
    Maintenance::factory()->for($system)->completed()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('systems.show', $system))
        ->assertInertia(fn ($page) => $page->has('maintenances', 2));
});
