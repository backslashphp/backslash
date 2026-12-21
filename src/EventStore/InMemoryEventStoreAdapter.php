<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\NewEvents;
use Backslash\Event\PendingEvent;
use Backslash\Event\PendingEvents;
use Backslash\Event\SequencedEvent;
use Backslash\Event\SequencedEvents;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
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

    public function readForDecision(NoEvents|AllEvents|Query $selection, ?int $onlyLatest = null): DecisionRead
    {
        if ($selection instanceof NoEvents) {
            return new DecisionRead(new PendingEvents(), new SequencePosition(0));
        }

        $events = $this->select($selection);
        if ($onlyLatest !== null) {
            $events = array_slice(array_reverse($events), 0, $onlyLatest);
        }

        return new DecisionRead(
            new PendingEvents(...array_map(fn (SequencedEvent $event): PendingEvent => $event->withoutPosition(), $events)),
            $this->head(),
        );
    }

    public function fetch(NoEvents|AllEvents|Query $selection, ReadOptions $options): SequencedEvents
    {
        if ($selection instanceof NoEvents) {
            return new SequencedEvents();
        }

        $events = $this->select($selection);
        if ($options->backwards) {
            $events = array_reverse($events);
        } else {
            $events = array_filter(
                $events,
                fn (SequencedEvent $event): bool => $event->position->isAfter($options->afterSequence),
            );
        }

        return new SequencedEvents(...array_slice($events, 0, $options->limit));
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

    /** @return list<SequencedEvent> The events of the selection, in order. */
    private function select(AllEvents|Query $selection): array
    {
        return array_values(array_filter(
            $this->events,
            fn (SequencedEvent $event): bool => $this->matcher->matches($selection, $event->event, $event->metadata),
        ));
    }

    /** The position of the last stored event, or 0 if there is none. */
    private function head(): SequencePosition
    {
        return array_last($this->events)?->position ?? new SequencePosition(0);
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
