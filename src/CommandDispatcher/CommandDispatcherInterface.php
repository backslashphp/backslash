<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

/**
 * Routes a command to the handler registered for its class.
 */
interface CommandDispatcherInterface
{
    /**
     * Passes the command to its handler, through the middlewares.
     *
     * @throws CommandHandlerNotFoundException If no handler is registered for the command's class.
     */
    public function dispatch(object $command): void;
}
