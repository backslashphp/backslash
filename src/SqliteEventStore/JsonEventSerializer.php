<?php

declare(strict_types=1);

namespace Backslash\SqliteEventStore;

use Backslash\Event\EventInterface;
use Backslash\EventNameResolver\EventNameResolverInterface;
use Backslash\Serializer\AdapterInterface;
use Backslash\Serializer\DeserializationException;
use Backslash\Serializer\SerializationException;
use InvalidArgumentException;
use JsonException;

final class JsonEventSerializer implements AdapterInterface
{
    private EventNameResolverInterface $eventNameResolver;

    public function __construct(EventNameResolverInterface $eventNameResolver)
    {
        $this->eventNameResolver = $eventNameResolver;
    }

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
        $fqcn = $this->eventNameResolver->resolveClass($type);
        /** @var EventInterface $fqcn */
        return $fqcn::fromArray($array);
    }
}
