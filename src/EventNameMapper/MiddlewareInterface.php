<?php

declare(strict_types=1);

namespace Backslash\EventNameMapper;

interface MiddlewareInterface
{
    public function toClass(string $eventName, EventNameMapperInterface $next): string;

    public function toName(string $eventClass, EventNameMapperInterface $next): string;
}
