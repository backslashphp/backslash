<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase;

use LogicException;

/**
 * A use case was built but never passed to runUseCases(): its assertions were never checked.
 */
final class UseCaseNotRunException extends LogicException
{
    public static function create(): self
    {
        return new self('A use case was built but never run: pass it to runUseCases().');
    }
}
