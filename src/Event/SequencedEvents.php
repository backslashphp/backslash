<?php

declare(strict_types=1);

namespace Backslash\Event;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Committed events, in the order they were read.
 *
 * @implements IteratorAggregate<int, SequencedEvent>
 */
final readonly class SequencedEvents implements IteratorAggregate, Countable
{
    /** @var list<SequencedEvent> */
    public array $events;

    public function __construct(SequencedEvent ...$events)
    {
        $this->events = array_values($events);
    }

    public function first(): ?SequencedEvent
    {
        return array_first($this->events);
    }

    public function last(): ?SequencedEvent
    {
        return array_last($this->events);
    }

    public function isEmpty(): bool
    {
        return $this->events === [];
    }

    /** @return Traversable<int, SequencedEvent> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->events);
    }

    public function count(): int
    {
        return count($this->events);
    }
}
