<?php

declare(strict_types=1);

namespace Backslash\EventBus;

interface EventBusInterface extends EventPublisherInterface
{
    public function subscribe(string $eventClass, EventHandlerInterface $subscriber): void;

    public function subscribeAll(EventHandlerInterface $subscriber): void;
}
