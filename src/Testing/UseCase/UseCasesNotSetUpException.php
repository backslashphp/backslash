<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase;

use LogicException;

/**
 * runUseCases() was called before setUpUseCases() received the application's services.
 */
final class UseCasesNotSetUpException extends LogicException
{
    public static function create(): self
    {
        return new self('runUseCases() was called before setUpUseCases(): call it in the setUp() of the test case.');
    }
}
