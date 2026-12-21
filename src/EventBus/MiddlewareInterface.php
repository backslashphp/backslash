<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\PendingEvents;

/**
 * Runs logic around the publication of events, such as logging or tracing.
 */
interface MiddlewareInterface
{
    /**
     * Calls $next->publish($events) to continue the chain, or does not to stop the publication.
     */
    public function publish(PendingEvents $events, EventPublisherInterface $next): void;
}
