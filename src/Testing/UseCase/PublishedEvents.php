<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase;

use Backslash\Event\PendingEvent;
use Backslash\Event\PendingEvents;
use Countable;

/**
 * The events published on the event bus by the when() part of a use case.
 */
final class PublishedEvents implements Countable
{
    private PendingEvents $events;

    public function __construct(PendingEvents $events)
    {
        $this->events = $events;
    }

    public function count(): int
    {
        return count($this->events);
    }

    /** @return list<PendingEvent> */
    public function getAll(): array
    {
        return $this->events->events;
    }

    /** @return list<PendingEvent> */
    public function getAllOf(string $fqcn): array
    {
        return array_values(array_filter(
            $this->events->events,
            fn (PendingEvent $event): bool => $event->event::class === $fqcn,
        ));
    }
}
