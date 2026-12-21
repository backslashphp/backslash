<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\SequencedEvent;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;

class TestInspector implements InspectorInterface
{
    /** @var list<int> */
    public array $positions = [];

    private NoEvents|AllEvents|Query $selection;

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
        $this->positions[] = $event->position->value;
    }
}
