<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\PendingEvent;

/**
 * Reacts to published events, for example by updating projections or triggering side effects. It runs synchronously,
 * as soon as the event store has appended the events and possibly before they are committed, so it receives them
 * without position.
 */
interface EventHandlerInterface
{
    public function handle(PendingEvent $event): void;
}
