<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

/**
 * @internal
 */
final class Router implements DispatcherInterface
{
    /** @var array<string, HandlerInterface> */
    private array $map = [];

    public function dispatch(object $command): void
    {
        $handler = $this->map[$command::class] ?? null;
        if ($handler === null) {
            throw CommandHandlerNotFoundException::forCommand($command);
        }
        $handler->handle($command);
    }

    public function registerHandler(string $commandClass, HandlerInterface $handler): void
    {
        $this->map[$commandClass] = $handler;
    }
}
