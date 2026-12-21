<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;

/**
 * The condition an append must meet, following the Dynamic Consistency Boundary specification: the append fails if
 * an event matching the selection follows the given position.
 *
 * - NoEvents checks nothing, and the position is ignored.
 * - AllEvents fails if any event follows the position.
 * - A Query fails if a matching event follows the position.
 *
 * Without a position (0), the append fails as soon as any matching event exists.
 */
final readonly class AppendCondition
{
    public NoEvents|AllEvents|Query $failIfEventsMatch;

    public SequencePosition $after;

    public function __construct(
        NoEvents|AllEvents|Query $failIfEventsMatch,
        SequencePosition $after = new SequencePosition(0),
    ) {
        $this->failIfEventsMatch = $failIfEventsMatch;
        $this->after = $after;
    }
}
