<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\EventInterface;
use LogicException;

/**
 * A handler using EventHandlerTrait received an event, but has no handle{EventName}() method for it.
 */
final class HandlerMethodNotFoundException extends LogicException
{
    public static function forEvent(EventInterface $event, string $method, object $handler): self
    {
        return new self(sprintf(
            'Event handler %s cannot handle event %s: method "%s" must be implemented.',
            $handler::class,
            $event::class,
            $method,
        ));
    }
}
