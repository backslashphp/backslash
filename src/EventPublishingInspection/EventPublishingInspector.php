<?php

declare(strict_types=1);

namespace Backslash\EventPublishingInspection;

use Backslash\Event\PendingEvents;
use Backslash\Event\SequencedEvent;
use Backslash\EventBus\EventBusInterface;
use Backslash\EventStore\InspectorInterface;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;

/**
 * Publishes again, one at a time, the committed events of a selection, for example to rebuild projections. Handlers
 * receive the events without their position, as when they are first published. The callbacks receive the event with
 * its position, so that a coordinator can keep a checkpoint.
 */
final class EventPublishingInspector implements InspectorInterface
{
    private EventBusInterface $eventBus;

    private NoEvents|AllEvents|Query $selection;

    /** @var ?callable(SequencedEvent): void */
    private $before;

    /** @var ?callable(SequencedEvent): void */
    private $after;

    /**
     * @param callable(SequencedEvent): void|null $before Called before each event is published.
     * @param callable(SequencedEvent): void|null $after  Called once each event is published, for example to save a
     *                                                    checkpoint.
     */
    public function __construct(
        EventBusInterface $eventBus,
        NoEvents|AllEvents|Query $selection = new AllEvents(),
        ?callable $before = null,
        ?callable $after = null,
    ) {
        $this->eventBus = $eventBus;
        $this->selection = $selection;
        $this->before = $before;
        $this->after = $after;
    }

    public function getQuery(): NoEvents|AllEvents|Query
    {
        return $this->selection;
    }

    public function inspect(SequencedEvent $event): void
    {
        if ($this->before !== null) {
            ($this->before)($event);
        }
        $this->eventBus->publish(new PendingEvents($event->withoutPosition()));
        if ($this->after !== null) {
            ($this->after)($event);
        }
    }
}
