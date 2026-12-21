<?php

declare(strict_types=1);

namespace Backslash\Serializer;

/**
 * Runs logic around serialization, for example to upcast a former version of an event payload before it is
 * deserialized. Call $next to continue the chain.
 */
interface MiddlewareInterface
{
    /**
     * @throws SerializationException If the value cannot be serialized.
     */
    public function serialize(mixed $value, SerializerInterface $next): string;

    /**
     * @throws DeserializationException If the payload cannot be deserialized.
     */
    public function deserialize(string $payload, ?string $type, SerializerInterface $next): mixed;
}
