<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\NewEvents;
use Backslash\Event\PendingEvents;
use DateTimeImmutable;

/**
 * The storage of the event store. Only the EventStore facade calls it: the application writes through a model and
 * storeChanges(), never through append().
 */
interface AdapterInterface
{
    /**
     * Appends the events if the condition holds, atomically.
     *
     * @param  DateTimeImmutable    $time The time proposed for every event. The adapter may store another one.
     * @return PendingEvents        One PendingEvent per NewEvent, in the same order, with the stored time.
     * @throws ConcurrencyException If an event matching the condition was appended after its position.
     */
    public function append(NewEvents $events, DateTimeImmutable $time, AppendCondition $condition): PendingEvents;

    /**
     * Deletes every event. Positions are not reused: the next event gets the position that follows the last one.
     */
    public function purge(): void;
}
