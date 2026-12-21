<?php

declare(strict_types=1);

namespace Backslash\EventNameMapper;

use RuntimeException;

/**
 * An event class has no stored name, or a stored name has no class, in the mapping.
 */
final class EventNameMappingException extends RuntimeException
{
    public static function forUnmappedClass(string $eventClass): self
    {
        return new self(sprintf('No event name is mapped to class %s.', $eventClass));
    }

    public static function forUnmappedName(string $eventName): self
    {
        return new self(sprintf('No event class is mapped to name "%s".', $eventName));
    }
}
