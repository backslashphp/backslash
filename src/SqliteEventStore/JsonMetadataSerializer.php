<?php

declare(strict_types=1);

namespace Backslash\SqliteEventStore;

use Backslash\Event\Metadata;
use Backslash\Serializer\AdapterInterface;
use Backslash\Serializer\DeserializationException;
use Backslash\Serializer\SerializationException;
use InvalidArgumentException;
use JsonException;

/**
 * Serializes metadata to a JSON object, and back. The type is ignored.
 */
final class JsonMetadataSerializer implements AdapterInterface
{
    /**
     * @throws InvalidArgumentException If the value is not a Metadata.
     */
    public function serialize(mixed $value): string
    {
        if (!$value instanceof Metadata) {
            throw new InvalidArgumentException();
        }
        if (empty($value->toArray())) {
            return '{}';
        }
        try {
            return json_encode($value->toArray(), JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new SerializationException($e->getMessage(), 0, $e);
        }
    }

    public function deserialize(string $payload, ?string $type = null): Metadata
    {
        try {
            $array = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new DeserializationException($e->getMessage(), 0, $e);
        }
        $metadata = new Metadata();
        foreach ($array as $key => $value) {
            // json_decode() turns numeric keys such as "123" into integers
            $metadata = $metadata->with((string) $key, $value);
        }
        return $metadata;
    }
}
