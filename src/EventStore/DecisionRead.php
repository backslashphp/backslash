<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\PendingEvents;

/**
 * What an adapter reads for a decision: the events of the selection, and the global head of the event store, read
 * atomically. The head, not the position of the last event read, becomes the position of the append condition.
 */
final readonly class DecisionRead
{
    public PendingEvents $events;

    public SequencePosition $head;

    public function __construct(PendingEvents $events, SequencePosition $head)
    {
        $this->events = $events;
        $this->head = $head;
    }
}
