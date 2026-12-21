<?php

declare(strict_types=1);

namespace Backslash\Event;

use Backslash\EventStore\SequencePosition;
use DateTimeImmutable;

/**
 * A committed event, read from the event store with its sequence position. Only consumers and inspectors see it.
 *
 * It does not extend PendingEvent on purpose: a handler must never be able to read a position, or it would work
 * when projections are rebuilt and break when events are published.
 */
final readonly class SequencedEvent
{
    public EventInterface $event;

    public Metadata $metadata;

    public DateTimeImmutable $time;

    public SequencePosition $position;

    public function __construct(
        EventInterface $event,
        Metadata $metadata,
        DateTimeImmutable $time,
        SequencePosition $position,
    ) {
        $this->event = $event;
        $this->metadata = $metadata;
        $this->time = $time;
        $this->position = $position;
    }

    /**
     * Returns the same event as event handlers receive it, for example to publish it again during a rebuild.
     */
    public function withoutPosition(): PendingEvent
    {
        return new PendingEvent($this->event, $this->metadata, $this->time);
    }
}
