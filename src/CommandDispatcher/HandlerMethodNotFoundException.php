<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

use LogicException;

/**
 * A handler using CommandHandlerTrait received a command, but has no handle{CommandName}() method for it.
 */
final class HandlerMethodNotFoundException extends LogicException
{
    public static function forCommand(object $command, string $method, object $handler): self
    {
        return new self(sprintf(
            'Command handler %s cannot handle command %s: method "%s" must be implemented.',
            $handler::class,
            $command::class,
            $method,
        ));
    }
}
