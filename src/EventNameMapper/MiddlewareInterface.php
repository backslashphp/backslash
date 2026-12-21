<?php

declare(strict_types=1);

namespace Backslash\EventNameMapper;

/**
 * Runs logic around the mapping, for example to map the names of a former version of an event. Call $next to continue
 * the chain.
 */
interface MiddlewareInterface
{
    public function toClass(string $eventName, EventNameMapperInterface $next): string;

    public function toName(string $eventClass, EventNameMapperInterface $next): string;
}
