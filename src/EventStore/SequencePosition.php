<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use InvalidArgumentException;

/**
 * The position of an event in the global log of the event store. Stored events start at 1; 0 means "before the first
 * event", which is the head of an empty event store.
 */
final readonly class SequencePosition
{
    public int $value;

    /**
     * @throws InvalidArgumentException If the value is negative.
     */
    public function __construct(int $value)
    {
        if ($value < 0) {
            throw new InvalidArgumentException(sprintf('A sequence position cannot be negative, got %d.', $value));
        }
        $this->value = $value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function isAfter(self $other): bool
    {
        return $this->value > $other->value;
    }

    public function isBefore(self $other): bool
    {
        return $this->value < $other->value;
    }
}
