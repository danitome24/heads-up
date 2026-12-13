<?php

namespace App\Listeners;

use App\Events\Incidents\IncidentPublished;
use App\Events\Incidents\IncidentResolved;
use App\Events\Incidents\IncidentUpdateAdded;
use App\Events\Maintenances\MaintenanceCancelled;
use App\Events\Maintenances\MaintenanceCompleted;
use App\Events\Maintenances\MaintenancePublished;
use App\Events\Maintenances\MaintenanceStarted;
use App\Events\Maintenances\MaintenanceUpdated;
use App\Models\System;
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
use App\Queries\EventAudience;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Notifies the audience of every event on an incident or a maintenance, one email per user.
 * See docs/specs/notifications.md and ADR 0004.
 *
 * Runs on the queue, never in the request. The audience (and why each user is in it) is
 * calculated here, when the event is notified. Each user's email is its own queued job, so a
 * failure is retried for that user alone.
 */
class NotifyEventAudience implements ShouldQueue
{
    /**
     * The incident or maintenance was removed (with its system) before this ran: drop it.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(private readonly EventAudience $audience) {}

    public function handle(
        IncidentPublished|IncidentUpdateAdded|IncidentResolved|MaintenancePublished|MaintenanceUpdated|MaintenanceStarted|MaintenanceCompleted|MaintenanceCancelled $event,
    ): void {
        $system = $this->systemOf($event);
        $users = $this->audience->get($system);

        if ($users->isEmpty()) {
            return;
        }

        $reasons = $this->audience->reasons($system);

        // The jobs table lives in the same database: queue every user's email or none, so a
        // retry of this listener never sends a second email to anyone.
        DB::transaction(function () use ($event, $users, $reasons): void {
            foreach ($users as $user) {
                // Left the audience between the two queries: not told.
                if (isset($reasons[$user->id])) {
                    $user->notify($this->notificationFor($event, $reasons[$user->id]));
                }
            }
        });
    }

    private function systemOf(object $event): System
    {
        return match (true) {
            $event instanceof IncidentUpdateAdded => $event->update->incident->system,
            $event instanceof IncidentPublished, $event instanceof IncidentResolved => $event->incident->system,
            $event instanceof MaintenancePublished, $event instanceof MaintenanceUpdated, $event instanceof MaintenanceStarted,
            $event instanceof MaintenanceCompleted, $event instanceof MaintenanceCancelled => $event->maintenance->system,
            default => throw new InvalidArgumentException('Not an incident or maintenance event: '.$event::class),
        };
    }

    private function notificationFor(object $event, AudienceReason $reason): EventNotification
    {
        return match (true) {
            $event instanceof IncidentPublished => new IncidentPublishedNotification($event->incident, $reason, $event->occurredAt),
            $event instanceof IncidentUpdateAdded => new IncidentUpdateAddedNotification($event->update, $reason, $event->occurredAt),
            $event instanceof IncidentResolved => new IncidentResolvedNotification($event->incident, $reason, $event->occurredAt),
            $event instanceof MaintenancePublished => new MaintenancePublishedNotification($event->maintenance, $reason, $event->occurredAt),
            $event instanceof MaintenanceUpdated => new MaintenanceUpdatedNotification($event->maintenance, $event->changed, $reason, $event->occurredAt),
            $event instanceof MaintenanceStarted => new MaintenanceStartedNotification($event->maintenance, $reason, $event->occurredAt),
            $event instanceof MaintenanceCompleted => new MaintenanceCompletedNotification($event->maintenance, $reason, $event->occurredAt),
            $event instanceof MaintenanceCancelled => new MaintenanceCancelledNotification($event->maintenance, $reason, $event->occurredAt),
            default => throw new InvalidArgumentException('Not an incident or maintenance event: '.$event::class),
        };
    }
}
