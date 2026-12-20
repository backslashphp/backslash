<?php

declare(strict_types=1);

namespace Backslash\EventNameResolver;

use Backslash\Event\EventInterface;
use InvalidArgumentException;

/**
 * Maps each event class to the name stored in the event store, from a mapping held by the application. A class can
 * be renamed or moved without touching stored events: only its entry in the mapping changes.
 *
 * The mapping must be a bijection: every class has its own name, and every name its own class.
 */
final class StaticMappingAdapter implements AdapterInterface
{
    /** @var array<class-string<EventInterface>, string> */
    private array $namesByClass;

    /** @var array<string, class-string<EventInterface>> */
    private array $classesByName;

    /**
     * @param  array<class-string<EventInterface>, string> $mapping
     * @throws InvalidArgumentException                    If two classes are mapped to the same name.
     */
    public function __construct(array $mapping)
    {
        $this->namesByClass = [];
        $this->classesByName = [];
        foreach ($mapping as $eventClass => $eventName) {
            if (array_key_exists($eventName, $this->classesByName)) {
                throw new InvalidArgumentException(sprintf(
                    'Event name "%s" is mapped to both %s and %s. Each class needs its own name.',
                    $eventName,
                    $this->classesByName[$eventName],
                    $eventClass,
                ));
            }
            $this->namesByClass[$eventClass] = $eventName;
            $this->classesByName[$eventName] = $eventClass;
        }
    }

    /** @throws EventNameMappingException */
    public function resolveClass(string $eventName): string
    {
        if (!array_key_exists($eventName, $this->classesByName)) {
            throw EventNameMappingException::forUnmappedName($eventName);
        }
        return $this->classesByName[$eventName];
    }

    /** @throws EventNameMappingException */
    public function resolveName(string $eventClass): string
    {
        if (!array_key_exists($eventClass, $this->namesByClass)) {
            throw EventNameMappingException::forUnmappedClass($eventClass);
        }
        return $this->namesByClass[$eventClass];
    }
}
