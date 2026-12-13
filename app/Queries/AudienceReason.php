<?php

namespace App\Queries;

/**
 * Why a user is in the audience of an event on a system: as a member or subscriber of the
 * system itself, or of a system directly subscribed to it (named in $via).
 *
 * Holds names, not models, so a queued notification can carry it as it was when the event
 * was notified.
 */
final readonly class AudienceReason
{
    public const MEMBER = 'member';

    public const SUBSCRIBER = 'subscriber';

    private function __construct(
        public string $role,
        public string $system,
        public ?string $via = null,
    ) {}

    public static function memberOf(string $system): self
    {
        return new self(self::MEMBER, $system);
    }

    public static function subscriberOf(string $system): self
    {
        return new self(self::SUBSCRIBER, $system);
    }

    /**
     * The user is a member of $via, a system directly subscribed to $system.
     */
    public static function memberVia(string $system, string $via): self
    {
        return new self(self::MEMBER, $system, $via);
    }

    /**
     * The user is subscribed to $via, a system directly subscribed to $system.
     */
    public static function subscriberVia(string $system, string $via): self
    {
        return new self(self::SUBSCRIBER, $system, $via);
    }

    /**
     * One sentence for the notification, e.g. "You are a member of API, which is subscribed to
     * Database."
     */
    public function sentence(): string
    {
        $own = $this->via ?? $this->system;

        $sentence = $this->role === self::MEMBER
            ? __('You are a member of :system', ['system' => $own])
            : __('You are subscribed to :system', ['system' => $own]);

        return $this->via === null
            ? $sentence.'.'
            : $sentence.__(', which is subscribed to :system.', ['system' => $this->system]);
    }
}
