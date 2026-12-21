<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\SequencedEvent;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;

/**
 * Receives, one at a time and in order, every committed event of its selection, for example to rebuild projections.
 */
interface InspectorInterface
{
    /**
     * Returns the selection of the events to inspect.
     */
    public function getQuery(): NoEvents|AllEvents|Query;

    /**
     * Receives the next event of the selection.
     */
    public function inspect(SequencedEvent $event): void;
}
