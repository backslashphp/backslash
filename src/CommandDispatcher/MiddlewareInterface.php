<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

/**
 * Runs logic around the dispatch of every command, such as logging, validation or a transaction.
 */
interface MiddlewareInterface
{
    /**
     * Calls $next->dispatch($command) to continue the chain, or does not to stop it.
     */
    public function dispatch(object $command, CommandDispatcherInterface $next): void;
}
