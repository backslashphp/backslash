<?php

declare(strict_types=1);

namespace Backslash\SqliteEventStore;

use Backslash\Event\EventInterface;
use Backslash\EventNameMapper\EventNameMapperInterface;
use Backslash\Serializer\AdapterInterface;
use Backslash\Serializer\DeserializationException;
use Backslash\Serializer\SerializationException;
use InvalidArgumentException;
use JsonException;

/**
 * Serializes an event to the JSON of its toArray(), and rebuilds it with fromArray() from the class the event name
 * mapper gives for its stored name.
 */
final class JsonEventSerializer implements AdapterInterface
{
    private EventNameMapperInterface $eventNameMapper;

    public function __construct(EventNameMapperInterface $eventNameMapper)
    {
        $this->eventNameMapper = $eventNameMapper;
    }

    /**
     * @throws InvalidArgumentException If the value is not an event.
     */
    public function serialize(mixed $value): string
    {
        if (!$value instanceof EventInterface) {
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

    /**
     * @param  string|null              $type The stored name of the event.
     * @throws InvalidArgumentException If the type is missing.
     */
    public function deserialize(string $payload, ?string $type = null): mixed
    {
        if (is_null($type)) {
            throw new InvalidArgumentException('Type must be provided.');
        }
        try {
            $array = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new DeserializationException($e->getMessage(), 0, $e);
        }
        $fqcn = $this->eventNameMapper->toClass($type);
        /** @var EventInterface $fqcn */
        return $fqcn::fromArray($array);
    }
}
