<?php

declare(strict_types=1);

namespace Backslash\SqliteTransactionEventStoreMiddleware;

use Backslash\Event\PendingEvents;
use Backslash\EventBus\EventBusInterface;
use Backslash\EventBus\EventHandlerInterface;
use Closure;

class CascadingTestEventBus implements EventBusInterface
{
    public ?Closure $onPublish = null;

    public function publish(PendingEvents $events): void
    {
        if ($this->onPublish !== null) {
            ($this->onPublish)($events);
        }
    }

    public function subscribe(string $eventClass, EventHandlerInterface $subscriber): void
    {
    }

    public function subscribeAll(EventHandlerInterface $subscriber): void
    {
    }
}
