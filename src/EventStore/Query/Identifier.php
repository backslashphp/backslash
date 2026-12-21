<?php

declare(strict_types=1);

namespace Backslash\EventStore\Query;

/**
 * A query filter matching the events that have an identifier with this name and value. For an identifier holding a
 * list of values, the event matches if the list contains the value.
 */
final readonly class Identifier
{
    public string $name;

    public string $value;

    private function __construct(string $name, string $value)
    {
        $this->name = $name;
        $this->value = $value;
    }

    public static function is(string $name, string $value): self
    {
        return new self($name, $value);
    }
}
