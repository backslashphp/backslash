<?php

declare(strict_types=1);

namespace Backslash\EventStoreReductionInspection;

use Backslash\EventStore\EventStoreInterface;

/**
 * Reduces the committed events of a reducer's selection to a final value.
 */
final class EventStoreReductionInspection
{
    private EventStoreInterface $eventStore;

    public function __construct(EventStoreInterface $eventStore)
    {
        $this->eventStore = $eventStore;
    }

    public function inspect(ReductionInspectorInterface $reducer): mixed
    {
        $reducer->reset();
        $this->eventStore->inspect($reducer);
        return $reducer->getResult();
    }
}
