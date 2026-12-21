<?php

declare(strict_types=1);

namespace Backslash\Serializer;

/**
 * Serializes values with PHP's serialize() and unserialize(), objects included. The type is ignored. Never use it on a
 * payload that does not come from the application's own storage: unserialize() can instantiate any class.
 */
final class SerializeFunctionSerializer implements AdapterInterface
{
    public function serialize(mixed $value): string
    {
        return serialize($value);
    }

    public function deserialize(string $payload, ?string $type = null): mixed
    {
        return unserialize($payload);
    }
}
