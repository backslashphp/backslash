<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\EventInterface;

/**
 * Delivers published events to the handlers subscribed to them, synchronously and in order.
 */
interface EventBusInterface extends EventPublisherInterface
{
    /**
     * Subscribes a handler to the events of a class. The class must match exactly: subclasses are not delivered.
     *
     * @param class-string<EventInterface> $eventClass
     */
    public function subscribe(string $eventClass, EventHandlerInterface $subscriber): void;

    /**
     * Subscribes a handler to every event. It runs after the handlers subscribed to the event's class, and only once
     * per event if it is also subscribed to that class.
     */
    public function subscribeAll(EventHandlerInterface $subscriber): void;
}
