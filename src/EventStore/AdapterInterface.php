<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\NewEvents;
use Backslash\Event\PendingEvents;
use Backslash\Event\SequencedEvents;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use DateTimeImmutable;

/**
 * The storage of the event store. Only the EventStore facade calls it: the application writes through a model and
 * storeChanges(), never through append().
 */
interface AdapterInterface
{
    /**
     * Reads the events a model needs for a decision, with the global head of the event store, atomically.
     *
     * NoEvents reads nothing, and its head is 0. With $onlyLatest, only the N most recent events of the selection are
     * read, most recent first; otherwise every event is read, in order. Events may have no position yet: with a
     * transactional event store, they include the events appended in the transaction.
     */
    public function readForDecision(NoEvents|AllEvents|Query $selection, ?int $onlyLatest = null): DecisionRead;

    /**
     * Reads committed events, each with its position. NoEvents reads nothing.
     *
     * A forward read returns the events after $options->afterSequence, in order. A backwards read starts from the end,
     * most recent first. Either returns at most $options->limit events.
     */
    public function fetch(NoEvents|AllEvents|Query $selection, ReadOptions $options): SequencedEvents;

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
