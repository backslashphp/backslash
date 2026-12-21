<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\NewEvents;
use Backslash\Event\PendingEvent;
use Backslash\Event\PendingEvents;
use Backslash\Event\SequencedEvent;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\QueryMatcher;
use DateTimeImmutable;

/**
 * Keeps events in memory, as objects, and filters them with the QueryMatcher. Meant for the application's tests: no
 * schema to create, and the same semantics as SqliteEventStoreAdapter.
 */
final class InMemoryEventStoreAdapter implements AdapterInterface
{
    /** @var list<SequencedEvent> */
    private array $events;

    private int $lastPosition;

    private QueryMatcher $matcher;

    public function __construct()
    {
        $this->events = [];
        $this->lastPosition = 0;
        $this->matcher = new QueryMatcher();
    }

    public function append(NewEvents $events, DateTimeImmutable $time, AppendCondition $condition): PendingEvents
    {
        if ($events->isEmpty()) {
            return new PendingEvents();
        }

        if ($this->failsCondition($condition)) {
            throw ConcurrencyException::forCondition($condition);
        }

        $pendingEvents = [];
        foreach ($events as $newEvent) {
            $this->events[] = new SequencedEvent(
                $newEvent->event,
                $newEvent->metadata,
                $time,
                new SequencePosition(++$this->lastPosition),
            );
            $pendingEvents[] = new PendingEvent($newEvent->event, $newEvent->metadata, $time);
        }
        return new PendingEvents(...$pendingEvents);
    }

    public function purge(): void
    {
        $this->events = [];
    }

    private function failsCondition(AppendCondition $condition): bool
    {
        if ($condition->failIfEventsMatch instanceof NoEvents) {
            return false;
        }
        foreach ($this->events as $event) {
            if (
                $event->position->isAfter($condition->after)
                && $this->matcher->matches($condition->failIfEventsMatch, $event->event, $event->metadata)
            ) {
                return true;
            }
        }
        return false;
    }
}
