<?php

declare(strict_types=1);

namespace Backslash\Repository;

use RuntimeException;

final class ModelNotLoadedException extends RuntimeException
{
    public static function forModel(object $model): self
    {
        return new self(sprintf(
            'Model of class %s was not loaded through this repository, or its changes were already stored. '
            . 'Load the model again before making a new decision.',
            $model::class,
        ));
    }
}
