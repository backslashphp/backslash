<?php

declare(strict_types=1);

namespace Backslash\Event;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Events recorded by a model, in the order they were recorded.
 *
 * @implements IteratorAggregate<int, NewEvent>
 */
final readonly class NewEvents implements IteratorAggregate, Countable
{
    /** @var list<NewEvent> */
    public array $events;

    public function __construct(NewEvent ...$events)
    {
        $this->events = array_values($events);
    }

    public function first(): ?NewEvent
    {
        return array_first($this->events);
    }

    public function last(): ?NewEvent
    {
        return array_last($this->events);
    }

    public function isEmpty(): bool
    {
        return $this->events === [];
    }

    /** @return Traversable<int, NewEvent> */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->events);
    }

    public function count(): int
    {
        return count($this->events);
    }
}
