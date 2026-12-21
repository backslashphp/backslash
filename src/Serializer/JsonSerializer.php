<?php

declare(strict_types=1);

namespace Backslash\Serializer;

use JsonException;

/**
 * Encodes values to JSON, and decodes JSON to arrays. The type is ignored.
 */
final class JsonSerializer implements AdapterInterface
{
    private int $flags;

    /**
     * @param int $flags The json_encode() flags. JSON_THROW_ON_ERROR is always added.
     */
    public function __construct(int $flags = JSON_FORCE_OBJECT)
    {
        $this->flags = $flags;
    }

    public function serialize(mixed $value): string
    {
        try {
            return json_encode($value, $this->flags | JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new SerializationException($e->getMessage(), 0, $e);
        }
    }

    public function deserialize(string $payload, ?string $type = null): mixed
    {
        try {
            return json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new DeserializationException($e->getMessage(), 0, $e);
        }
    }
}
