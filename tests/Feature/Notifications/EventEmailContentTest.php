<?php

use App\Models\Incident;
use App\Models\IncidentUpdate;
use App\Models\Maintenance;
use App\Models\System;
use App\Models\User;
use App\Notifications\EventNotification;
use App\Notifications\Incidents\IncidentPublishedNotification;
use App\Notifications\Incidents\IncidentResolvedNotification;
use App\Notifications\Incidents\IncidentUpdateAddedNotification;
use App\Notifications\Maintenances\MaintenanceCancelledNotification;
use App\Notifications\Maintenances\MaintenanceCompletedNotification;
use App\Notifications\Maintenances\MaintenancePublishedNotification;
use App\Notifications\Maintenances\MaintenanceStartedNotification;
use App\Notifications\Maintenances\MaintenanceUpdatedNotification;
use App\Queries\AudienceReason;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-18 09:30:00'));
    $this->system = System::factory()->create(['name' => 'Database']);
    $this->reason = AudienceReason::memberVia('Database', 'API');
    $this->incident = Incident::factory()->for($this->system)->create(['title' => 'Database is down', 'description' => 'Writes fail.']);
    $this->maintenance = Maintenance::factory()->for($this->system)->create([
        'title' => 'Database upgrade',
        'description' => 'Moving to the new version.',
        'scheduled_start' => CarbonImmutable::parse('2026-12-20 02:00:00'),
        'estimated_end' => CarbonImmutable::parse('2026-12-20 06:00:00'),
    ]);
});

/**
 * @return array{subject: string, lines: list<string>, action: string, url: string}
 */
function emailOf(EventNotification $notification): array
{
    $mail = $notification->toMail(User::factory()->make());

    return ['subject' => $mail->subject, 'lines' => $mail->introLines, 'action' => $mail->actionText, 'url' => $mail->actionUrl];
}

test('an incident email says what happened, when, why, and links to the incident', function (Closure $make, string $subject, string $happened, array $details) {
    $email = emailOf($make($this->incident, $this->reason, now()));

    expect($email)->toBe([
        'subject' => "[Database] {$subject}",
        'lines' => [
            "{$happened} on 18 Dec 2026, 09:30 UTC.",
            'You are a member of API, which is subscribed to Database.',
            '**Database is down**',
            ...$details,
        ],
        'action' => 'View the incident',
        'url' => route('systems.incidents.show', [$this->system, $this->incident]),
    ]);
})->with([
    'published' => [
        fn ($incident, $reason, $at) => new IncidentPublishedNotification($incident, $reason, $at),
        'Incident: Database is down', 'An incident was published on Database', ['Writes fail.'],
    ],
    'update added' => [
        fn ($incident, $reason, $at) => new IncidentUpdateAddedNotification(
            IncidentUpdate::factory()->for($incident)->create(['message' => 'Failing over to the replica.']), $reason, $at),
        'Incident update: Database is down', 'The incident on Database has a new update', ['Failing over to the replica.'],
    ],
    'resolved with a closing message' => [
        fn ($incident, $reason, $at) => new IncidentResolvedNotification(tap($incident)->update(['closing_message' => 'Replica promoted.']), $reason, $at),
        'Incident resolved: Database is down', 'The incident on Database was resolved', ['Closing message: Replica promoted.'],
    ],
    'resolved without a closing message' => [
        fn ($incident, $reason, $at) => new IncidentResolvedNotification($incident, $reason, $at),
        'Incident resolved: Database is down', 'The incident on Database was resolved', [],
    ],
]);

test('a maintenance email also gives the description, scheduled start and estimated end', function (Closure $make, string $subject, string $happened, array $before) {
    $email = emailOf($make($this->maintenance, $this->reason, now()));

    expect($email)->toBe([
        'subject' => "[Database] {$subject}",
        'lines' => [
            "{$happened} on 18 Dec 2026, 09:30 UTC.",
            'You are a member of API, which is subscribed to Database.',
            '**Database upgrade**',
            ...$before,
            'Moving to the new version.',
            'Scheduled start: 20 Dec 2026, 02:00 UTC',
            'Estimated end: 20 Dec 2026, 06:00 UTC',
        ],
        'action' => 'View the maintenance',
        'url' => route('systems.maintenances.show', [$this->system, $this->maintenance]),
    ]);
})->with([
    'published' => [
        fn ($maintenance, $reason, $at) => new MaintenancePublishedNotification($maintenance, $reason, $at),
        'Maintenance published: Database upgrade', 'A maintenance was published on Database', [],
    ],
    'updated' => [
        fn ($maintenance, $reason, $at) => new MaintenanceUpdatedNotification($maintenance, ['scheduled_start', 'estimated_end'], $reason, $at),
        'Maintenance updated: Database upgrade', 'The maintenance on Database was updated', ['Changed: scheduled start, estimated end.'],
    ],
    'started' => [
        fn ($maintenance, $reason, $at) => new MaintenanceStartedNotification($maintenance, $reason, $at),
        'Maintenance started: Database upgrade', 'The maintenance on Database started', [],
    ],
    'completed' => [
        fn ($maintenance, $reason, $at) => new MaintenanceCompletedNotification($maintenance, $reason, $at),
        'Maintenance completed: Database upgrade', 'The maintenance on Database was completed', [],
    ],
    'cancelled' => [
        fn ($maintenance, $reason, $at) => new MaintenanceCancelledNotification($maintenance, $reason, $at),
        'Maintenance cancelled: Database upgrade', 'The maintenance on Database was cancelled', [],
    ],
]);

test('the reason names the role and, if any, the system subscribed to the one with the event', function (AudienceReason $reason, string $sentence) {
    expect($reason->sentence())->toBe($sentence);
})->with([
    'member' => [AudienceReason::memberOf('Database'), 'You are a member of Database.'],
    'subscriber' => [AudienceReason::subscriberOf('Database'), 'You are subscribed to Database.'],
    'member via' => [AudienceReason::memberVia('Database', 'API'), 'You are a member of API, which is subscribed to Database.'],
    'subscriber via' => [AudienceReason::subscriberVia('Database', 'API'), 'You are subscribed to API, which is subscribed to Database.'],
]);
