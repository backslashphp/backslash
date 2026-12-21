<?php

declare(strict_types=1);

namespace Backslash\Event;

use NoDiscard;

/**
 * Technical information stored with an event, such as a correlation ID, the user or the tenant, as string values by
 * key. It is given by the metadata provider when a model records the event, and read back with the event.
 */
final readonly class Metadata
{
    /** @var array<string, string> */
    private array $data;

    public function __construct()
    {
        $this->data = [];
    }

    /**
     * Returns the value of the key, or null if the key is absent.
     */
    public function get(string $key): ?string
    {
        return $this->data[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    /**
     * Returns a copy with the value added, or replaced if the key is already present.
     */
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
