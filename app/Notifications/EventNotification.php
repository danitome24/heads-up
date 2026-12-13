<?php

namespace App\Notifications;

use App\Models\System;
use App\Queries\AudienceReason;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The email sent to one user of the audience about one event. See docs/specs/notifications.md.
 *
 * Queued (one job per user), so a user's failure or retry never touches the rest of the
 * audience. Dropped if its user, incident or maintenance is gone by the time it is sent.
 */
abstract class EventNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public readonly AudienceReason $reason,
        public readonly CarbonInterface $occurredAt,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $system = $this->system();

        $mail = (new MailMessage)
            ->subject("[{$system->name}] {$this->subject()}")
            ->line(__(':happened on :when.', ['happened' => $this->happened(), 'when' => self::formatDate($this->occurredAt)]))
            ->line($this->reason->sentence())
            ->line('**'.$this->title().'**');

        foreach ($this->details() as $line) {
            $mail->line($line);
        }

        return $mail->action($this->actionText(), $this->url());
    }

    /**
     * The system of the incident or maintenance.
     */
    abstract protected function system(): System;

    /**
     * The subject, after the system's name.
     */
    abstract protected function subject(): string;

    /**
     * What happened, e.g. "An incident was published on Database". The date is appended.
     */
    abstract protected function happened(): string;

    /**
     * The title of the incident or maintenance.
     */
    abstract protected function title(): string;

    /**
     * The lines after the title: the latest message or description, and dates.
     *
     * @return list<string>
     */
    abstract protected function details(): array;

    abstract protected function actionText(): string;

    /**
     * The link to the incident or maintenance in heads-up.
     */
    abstract protected function url(): string;

    protected static function formatDate(CarbonInterface $date): string
    {
        return $date->format('j M Y, H:i T');
    }
}
