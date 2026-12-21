<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

use LogicException;

/**
 * A command was dispatched, but no handler is registered for its class.
 */
final class CommandHandlerNotFoundException extends LogicException
{
    public static function forCommand(object $command): self
    {
        return new self(sprintf('No handler is registered for command %s.', $command::class));
    }
}
