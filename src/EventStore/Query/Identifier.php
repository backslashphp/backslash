<?php

declare(strict_types=1);

namespace Backslash\EventStore\Query;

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
