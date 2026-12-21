<?php

declare(strict_types=1);

namespace Backslash\EventNameMapper;

/**
 * Stores the fully qualified class name of each event as its name. Convenient for development and demos, but renaming
 * or moving an event class then breaks the events already stored: use StaticMappingAdapter in production.
 */
final class FqcnMappingAdapter implements AdapterInterface
{
    public function toClass(string $eventName): string
    {
        return $eventName;
    }

    public function toName(string $eventClass): string
    {
        return $eventClass;
    }
}
