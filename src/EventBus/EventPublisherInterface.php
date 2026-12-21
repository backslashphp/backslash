<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\PendingEvents;

/**
 * Publishes events to their handlers.
 */
interface EventPublisherInterface
{
    /**
     * Passes each event, in order, to the handlers subscribed to it. An exception thrown by a handler stops the
     * publication and propagates to the caller.
     */
    public function publish(PendingEvents $events): void;
}
