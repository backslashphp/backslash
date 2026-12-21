<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use LogicException;

/**
 * An adapter returned a number of PendingEvent that differs from the number of NewEvent it received.
 */
final class UnexpectedAppendResultException extends LogicException
{
    public static function forCount(AdapterInterface $adapter, int $expected, int $actual): self
    {
        return new self(sprintf(
            'Adapter %s returned %d pending events for %d new events. An adapter returns one PendingEvent per NewEvent, in the same order.',
            $adapter::class,
            $actual,
            $expected,
        ));
    }
}
