<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\PendingEvents;

interface MiddlewareInterface
{
    public function publish(PendingEvents $events, EventPublisherInterface $next): void;
}
