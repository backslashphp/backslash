<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase;

use LogicException;

final class UseCasesNotSetUpException extends LogicException
{
    public static function create(): self
    {
        return new self('runUseCases() was called before setUpUseCases(): call it in the setUp() of the test case.');
    }
}
