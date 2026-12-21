<?php

declare(strict_types=1);

namespace Backslash\Event;

use DateTimeImmutable;

/**
 * An event written to the event store, with the time it was stored at, but without its sequence position: an event
 * store may only assign positions at commit. Event handlers and models receive pending events.
 */
final readonly class PendingEvent
{
    public EventInterface $event;

    public Metadata $metadata;

    public DateTimeImmutable $time;

    public function __construct(EventInterface $event, Metadata $metadata, DateTimeImmutable $time)
    {
        $this->event = $event;
        $this->metadata = $metadata;
        $this->time = $time;
    }
}
