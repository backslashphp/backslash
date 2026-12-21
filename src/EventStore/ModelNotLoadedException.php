<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use LogicException;

final class ModelNotLoadedException extends LogicException
{
    public static function forModel(object $model): self
    {
        return new self(sprintf(
            'Model of class %s was not loaded through this event store, or its changes were already stored. '
            . 'Load the model again before making a new decision.',
            $model::class,
        ));
    }
}
