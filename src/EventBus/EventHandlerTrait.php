<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\PendingEvent;

/**
 * Routes each event to a method of the handler named after the event's short class name, with the event and its
 * envelope: a StudentRegisteredEvent goes to handleStudentRegisteredEvent($event, $envelope).
 */
trait EventHandlerTrait
{
    /**
     * @throws HandlerMethodNotFoundException If the handler has no method for the event.
     */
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
