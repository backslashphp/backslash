<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\EventInterface;
use LogicException;

/**
 * A recorded event does not match the selection its model was loaded with. Two concurrent decisions could then both
 * succeed without seeing each other: the consistency boundary is wrong, and nothing is written.
 */
final class EventNotCoveredException extends LogicException
{
    public static function forEvent(EventInterface $event, object $model): self
    {
        return new self(sprintf(
            'Event %s recorded by model %s does not match the selection the model was loaded with. '
            . 'Widen the selection so that it covers every event the model records.',
            $event::class,
            $model::class,
        ));
    }
}
