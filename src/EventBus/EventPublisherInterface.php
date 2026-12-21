<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\PendingEvents;

interface EventPublisherInterface
{
    public function publish(PendingEvents $events): void;
}
