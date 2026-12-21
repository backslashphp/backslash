<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\PendingEvent;

trait EventHandlerTrait
{
    public function handle(PendingEvent $event): void
    {
        $classParts = explode('\\', $event->event::class);
        $method = 'handle' . end($classParts);

        if (!method_exists($this, $method)) {
            throw HandlerMethodNotFoundException::forEvent($event->event, $method, $this);
        }
        $this->$method($event->event, $event);
    }
}
