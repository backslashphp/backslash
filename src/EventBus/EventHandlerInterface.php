<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\PendingEvent;

interface EventHandlerInterface
{
    public function handle(PendingEvent $event): void;
}
