<?php

declare(strict_types=1);

namespace Backslash\EventNameMapper;

/**
 * A link of the mapper's middleware chain: passes each call to its middleware, with the next link.
 *
 * @internal
 */
final class MiddlewareDelegator implements EventNameMapperInterface
{
    private MiddlewareInterface $middleware;

    private ?EventNameMapperInterface $next;

    public function __construct(MiddlewareInterface $middleware, ?EventNameMapperInterface $next)
    {
        $this->middleware = $middleware;
        $this->next = $next;
    }

    public function toClass(string $eventName): string
    {
        return $this->middleware->toClass($eventName, $this->next);
    }

    public function toName(string $eventClass): string
    {
        return $this->middleware->toName($eventClass, $this->next);
    }
}
