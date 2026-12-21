<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\PendingEvents;

/**
 * A link of the event bus's middleware chain: passes the events to its middleware, with the next link.
 *
 * @internal
 */
final class MiddlewareDelegator implements EventPublisherInterface
{
    private MiddlewareInterface $middleware;

    private EventPublisherInterface $next;

    public function __construct(MiddlewareInterface $middleware, EventPublisherInterface $next)
    {
        $this->middleware = $middleware;
        $this->next = $next;
    }

    public function publish(PendingEvents $events): void
    {
        $this->middleware->publish($events, $this->next);
    }
}
