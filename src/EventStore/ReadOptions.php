<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use InvalidArgumentException;

/**
 * How committed events are read: in which direction, after which position, and how many at most.
 *
 * A forward read returns events after a position, in order. A backwards read always starts from the end of the log,
 * so it takes no position: "after" has no meaning when going down.
 */
final readonly class ReadOptions
{
    /** Exclusive: only events whose position is greater are read. Always 0 for a backwards read. */
    public SequencePosition $afterSequence;

    /** The maximum number of events to read, or null to read them all. */
    public ?int $limit;

    public bool $backwards;

    private function __construct(SequencePosition $afterSequence, ?int $limit, bool $backwards)
    {
        if ($limit !== null && $limit < 1) {
            throw new InvalidArgumentException(sprintf('The read limit must be at least 1, got %d.', $limit));
        }
        $this->afterSequence = $afterSequence;
        $this->limit = $limit;
        $this->backwards = $backwards;
    }

    /**
     * Reads in order, after a position, or from the start without one.
     *
     * @throws InvalidArgumentException If the limit is lower than 1.
     */
    public static function forward(?SequencePosition $afterSequence = null, ?int $limit = null): self
    {
        return new self($afterSequence ?? new SequencePosition(0), $limit, false);
    }

    /**
     * Reads from the end, most recent first.
     *
     * @throws InvalidArgumentException If the limit is lower than 1.
     */
    public static function backwards(?int $limit = null): self
    {
        return new self(new SequencePosition(0), $limit, true);
    }
}
