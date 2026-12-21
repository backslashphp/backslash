<?php

declare(strict_types=1);

namespace Backslash\EventStore;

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
