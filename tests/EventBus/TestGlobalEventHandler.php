<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\EventInterface;
use Backslash\Event\PendingEvent;

class TestGlobalEventHandler implements EventHandlerInterface
{
    /** @var EventInterface[] */
    private array $handledEvents = [];

    public function handle(PendingEvent $event): void
    {
        $this->handledEvents[] = $event->event;
    }

    /** @return EventInterface[] */
    public function getHandledEvents(): array
    {
        return $this->handledEvents;
    }
}
