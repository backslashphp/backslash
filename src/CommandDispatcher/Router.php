<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

/**
 * The last link of the dispatcher's middleware chain: passes each command to the handler registered for its class.
 *
 * @internal
 */
final class Router implements CommandDispatcherInterface
{
    /** @var array<string, CommandHandlerInterface> */
    private array $map = [];

    public function dispatch(object $command): void
    {
        $handler = $this->map[$command::class] ?? null;
        if ($handler === null) {
            throw CommandHandlerNotFoundException::forCommand($command);
        }
        $handler->handle($command);
    }

    public function registerHandler(string $commandClass, CommandHandlerInterface $handler): void
    {
        $this->map[$commandClass] = $handler;
    }
}
