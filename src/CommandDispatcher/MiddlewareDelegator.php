<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

/**
 * A link of the dispatcher's middleware chain: passes the command to its middleware, with the next link.
 *
 * @internal
 */
final class MiddlewareDelegator implements CommandDispatcherInterface
{
    private MiddlewareInterface $middleware;

    private ?CommandDispatcherInterface $next;

    public function __construct(MiddlewareInterface $middleware, ?CommandDispatcherInterface $next = null)
    {
        $this->middleware = $middleware;
        $this->next = $next;
    }

    public function dispatch(object $command): void
    {
        $this->middleware->dispatch($command, $this->next);
    }
}
