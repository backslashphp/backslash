<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\SequencedEvent;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;

/**
 * An inspector that passes each event of its selection to a callable, for a one-off inspection without a class.
 */
final class CallableInspector implements InspectorInterface
{
    /** @var callable(SequencedEvent): void */
    private $callable;

    private NoEvents|AllEvents|Query $selection;

    /** @param callable(SequencedEvent): void $callable */
    public function __construct(callable $callable, NoEvents|AllEvents|Query $selection)
    {
        $this->callable = $callable;
        $this->selection = $selection;
    }

    public function getQuery(): NoEvents|AllEvents|Query
    {
        return $this->selection;
    }

    public function inspect(SequencedEvent $event): void
    {
        ($this->callable)($event);
    }
}
