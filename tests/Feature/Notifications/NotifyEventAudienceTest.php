<?php

use App\Actions\Incidents\AddIncidentUpdate;
use App\Actions\Incidents\PublishIncident;
use App\Actions\Incidents\ResolveIncident;
use App\Actions\Maintenances\CancelMaintenance;
use App\Actions\Maintenances\CompleteMaintenance;
use App\Actions\Maintenances\PublishMaintenance;
use App\Actions\Maintenances\StartDueMaintenances;
use App\Actions\Maintenances\UpdateMaintenance;
use App\Listeners\NotifyEventAudience;
use App\Models\Incident;
use App\Models\Maintenance;
use App\Models\System;
use App\Models\User;
use App\Notifications\Incidents\IncidentPublishedNotification;
use App\Notifications\Incidents\IncidentResolvedNotification;
use App\Notifications\Incidents\IncidentUpdateAddedNotification;
use App\Notifications\Maintenances\MaintenanceCancelledNotification;
use App\Notifications\Maintenances\MaintenanceCompletedNotification;
use App\Notifications\Maintenances\MaintenancePublishedNotification;
use App\Notifications\Maintenances\MaintenanceStartedNotification;
use App\Notifications\Maintenances\MaintenanceUpdatedNotification;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Fixtures\WhoNeedsToKnowExample;

/**
 * Each spec event, raised on a system by its Action, with the notification it must send.
 *
 * @return array<string, array{class-string, Closure(System, User): mixed}>
 */
function everyEvent(): array
{
    return [
        'incident published' => [IncidentPublishedNotification::class, fn (System $system, User $member) => app(PublishIncident::class)
            ->handle($system, $member, ['title' => 'API is down', 'description' => 'Requests fail.'])],
        'incident update added' => [IncidentUpdateAddedNotification::class, fn (System $system, User $member) => app(AddIncidentUpdate::class)
            ->handle(Incident::factory()->for($system)->create(), $member, 'Rolling back.')],
        'incident resolved' => [IncidentResolvedNotification::class, fn (System $system, User $member) => app(ResolveIncident::class)
            ->handle(Incident::factory()->for($system)->create(), $member, 'Fixed.')],
        'maintenance published' => [MaintenancePublishedNotification::class, fn (System $system) => app(PublishMaintenance::class)
            ->handle($system, ['title' => 'Upgrade', 'description' => 'New version.', 'scheduled_start' => now()->addDay(), 'estimated_end' => now()->addDay()->addHours(2)])],
        'maintenance updated' => [MaintenanceUpdatedNotification::class, fn (System $system) => app(UpdateMaintenance::class)
            ->handle(Maintenance::factory()->for($system)->create(), ['title' => 'Bigger upgrade'])],
        'maintenance started' => [MaintenanceStartedNotification::class, function (System $system) {
            Maintenance::factory()->for($system)->create(['scheduled_start' => now()->subMinute(), 'estimated_end' => now()->addHour()]);

            return app(StartDueMaintenances::class)->handle();
        }],
        'maintenance completed' => [MaintenanceCompletedNotification::class, fn (System $system) => app(CompleteMaintenance::class)
            ->handle(Maintenance::factory()->for($system)->inProgress()->create())],
        'maintenance cancelled' => [MaintenanceCancelledNotification::class, fn (System $system) => app(CancelMaintenance::class)
            ->handle(Maintenance::factory()->for($system)->create())],
    ];
}

dataset('events', everyEvent());

test('every event queues the notifying listener and sends nothing in the request', function (string $notification, Closure $raise) {
    Queue::fake();
    Notification::fake();
    $example = WhoNeedsToKnowExample::create();

    $raise($example->api, $example->pere);

    Queue::assertPushed(CallQueuedListener::class, 1);
    Queue::assertPushed(CallQueuedListener::class, fn (CallQueuedListener $job) => $job->class === NotifyEventAudience::class);
    Notification::assertNothingSent();
})->with('events');

test('publishing an incident over HTTP only queues the notification work', function () {
    Queue::fake();
    Notification::fake();
    $example = WhoNeedsToKnowExample::create();

    $this->actingAs($example->pere)
        ->post(route('systems.incidents.store', $example->api), ['title' => 'API is down', 'description' => 'Requests fail.'])
        ->assertSessionHasNoErrors();

    Queue::assertPushed(CallQueuedListener::class, fn (CallQueuedListener $job) => $job->class === NotifyEventAudience::class);
    Notification::assertNothingSent();
});

test('every event emails each user of the audience exactly once', function (string $notification, Closure $raise) {
    Notification::fake();
    $example = WhoNeedsToKnowExample::create();

    $raise($example->api, $example->pere);

    // Marta is subscribed to API and to Checkout (subscribed to API): one email all the same.
    foreach ([$example->pere, $example->ana, $example->marta] as $user) {
        Notification::assertSentToTimes($user, $notification, 1);
    }
    Notification::assertNotSentTo($example->luis, $notification);
    Notification::assertCount(3);
})->with('events');

test('each email carries why its user is told', function () {
    Notification::fake();
    $example = WhoNeedsToKnowExample::create();

    app(PublishIncident::class)->handle($example->api, $example->pere, ['title' => 'API is down', 'description' => 'Requests fail.']);

    $reasonOf = fn (User $user) => Notification::sent($user, IncidentPublishedNotification::class)->sole()->reason->sentence();
    expect($reasonOf($example->pere))->toBe('You are a member of API.')
        ->and($reasonOf($example->marta))->toBe('You are subscribed to API.')
        ->and($reasonOf($example->ana))->toBe('You are subscribed to Checkout, which is subscribed to API.');
});

test('an empty audience gets nothing', function () {
    Notification::fake();
    $system = System::factory()->create();

    app(CancelMaintenance::class)->handle(Maintenance::factory()->for($system)->create());

    Notification::assertNothingSent();
});

test('the audience is calculated for each event, as it is at that moment', function () {
    Notification::fake();
    $example = WhoNeedsToKnowExample::create();
    $newcomer = User::factory()->create();

    $incident = app(PublishIncident::class)->handle($example->api, $example->pere, ['title' => 'API is down', 'description' => 'Requests fail.']);
    $example->api->userSubscribers()->attach($newcomer);
    $example->api->userSubscribers()->detach($example->marta);
    $example->checkout->userSubscribers()->detach($example->marta);
    app(AddIncidentUpdate::class)->handle($incident, $example->pere, 'Rolling back.');

    Notification::assertNotSentTo($newcomer, IncidentPublishedNotification::class);
    Notification::assertSentToTimes($newcomer, IncidentUpdateAddedNotification::class, 1);
    Notification::assertSentToTimes($example->marta, IncidentPublishedNotification::class, 1);
    Notification::assertNotSentTo($example->marta, IncidentUpdateAddedNotification::class);
});
