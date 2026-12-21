<?php

declare(strict_types=1);

namespace Backslash\Event;

use NoDiscard;

final readonly class Metadata
{
    /** @var array<string, string> */
    private array $data;

    public function __construct()
    {
        $this->data = [];
    }

    public function get(string $key): ?string
    {
        return $this->data[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    #[NoDiscard]
    public function with(string $key, string $value): self
    {
        return clone($this, ['data' => array_replace($this->data, [$key => $value])]);
    }

    /** @return array<string, string> */
    public function toArray(): array
    {
        return $this->data;
    }
}
