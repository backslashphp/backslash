<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\PendingEvent;

/**
 * Reacts to published events, for example by updating projections or triggering side effects. It runs before the
 * events are committed, in the same transaction, so it receives them without position.
 */
interface EventHandlerInterface
{
    public function handle(PendingEvent $event): void;
}
