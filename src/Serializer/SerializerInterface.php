<?php

declare(strict_types=1);

namespace Backslash\Serializer;

/**
 * Turns values into strings for storage, and back.
 */
interface SerializerInterface
{
    /**
     * @throws SerializationException If the value cannot be serialized.
     */
    public function serialize(mixed $value): string;

    /**
     * @param  string|null              $type What the payload holds, when the payload alone does not tell it, such as
     *                                        the stored name of an event.
     * @throws DeserializationException If the payload cannot be deserialized.
     */
    public function deserialize(string $payload, ?string $type = null): mixed;
}
