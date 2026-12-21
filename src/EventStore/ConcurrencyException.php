<?php

declare(strict_types=1);

namespace Backslash\EventStore;

/**
 * An event of the model's selection was appended after the model was loaded: the decision was made on outdated
 * events, and nothing was written. Load the model again and retry.
 */
final class ConcurrencyException extends EventStoreException
{
    public static function forCondition(AppendCondition $condition): self
    {
        return new self(sprintf(
            'An event matching the append condition was appended after position %d. Load the model again and retry.',
            $condition->after->value,
        ));
    }
}
