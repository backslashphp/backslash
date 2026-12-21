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
    public function getQuery(): NoEvents|AllEvents|Query;

    public function inspect(SequencedEvent $event): void;
}
