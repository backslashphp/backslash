<?php

declare(strict_types=1);

namespace Backslash\EventNameMapper;

use Backslash\Event\EventInterface;

/**
 * Maps each event class to the name stored in the event store, and back. The mapping is a bijection: every class has
 * its own name, and every name its own class.
 */
interface EventNameMapperInterface
{
    /**
     * @param  class-string<EventInterface> $eventClass
     * @throws EventNameMappingException    If the class is not mapped.
     */
    public function toName(string $eventClass): string;

    /**
     * @return class-string<EventInterface>
     * @throws EventNameMappingException    If the name is not mapped.
     */
    public function toClass(string $eventName): string;
}
