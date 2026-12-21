<?php

declare(strict_types=1);

namespace Backslash\EventStoreReductionInspection;

use Backslash\Event\SequencedEvent;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;

class TestReducer implements ReductionInspectorInterface
{
    private NoEvents|AllEvents|Query $selection;

    private int $eventCount = 0;

    public function __construct(NoEvents|AllEvents|Query $selection = new AllEvents())
    {
        $this->selection = $selection;
    }

    public function getQuery(): NoEvents|AllEvents|Query
    {
        return $this->selection;
    }

    public function inspect(SequencedEvent $event): void
    {
        $this->eventCount++;
    }

    public function getResult(): mixed
    {
        return $this->eventCount;
    }

    public function reset(): void
    {
        $this->eventCount = 0;
    }
}
