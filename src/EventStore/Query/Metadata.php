<?php

declare(strict_types=1);

namespace Backslash\EventStore\Query;

/**
 * A query filter matching the events whose metadata has this key and value.
 */
final readonly class Metadata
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
