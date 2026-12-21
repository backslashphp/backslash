<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\PendingEvents;
use Backslash\EventBus\EventBusInterface;
use Backslash\EventBus\EventHandlerInterface;
use Closure;

/**
 * Remembers what it publishes, and runs an optional callback on each publication.
 */
class RecordingEventBus implements EventBusInterface
{
    /** @var list<PendingEvents> */
    public array $published = [];

    public ?Closure $onPublish = null;

    public function publish(PendingEvents $events): void
    {
        $this->published[] = $events;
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
