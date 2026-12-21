<?php

declare(strict_types=1);

namespace Backslash\Event;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Events written to the event store, in the order they were written.
 *
 * @implements IteratorAggregate<int, PendingEvent>
 */
final readonly class PendingEvents implements IteratorAggregate, Countable
{
    /** @var list<PendingEvent> */
    public array $events;

    public function __construct(PendingEvent ...$events)
    {
        $this->events = array_values($events);
    }

    public function first(): ?PendingEvent
    {
        return array_first($this->events);
    }

    public function last(): ?PendingEvent
    {
        return array_last($this->events);
    }

    public function isEmpty(): bool
    {
        return $this->events === [];
    }

    /** @return Traversable<int, PendingEvent> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->events);
    }

    public function count(): int
    {
        return count($this->events);
    }
}
