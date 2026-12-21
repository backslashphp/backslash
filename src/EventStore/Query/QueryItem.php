<?php

declare(strict_types=1);

namespace Backslash\EventStore\Query;

use Backslash\Event\EventInterface;
use NoDiscard;

/**
 * One item of a query. Its filters combine with AND, and the classes of its EventClass filters combine with OR.
 * An item without an EventClass filter matches every class.
 */
final readonly class QueryItem
{
    /** @var list<class-string<EventInterface>> */
    public array $eventClasses;

    /** @var list<Identifier> */
    public array $identifiers;

    /** @var list<Metadata> */
    public array $metadata;

    public function __construct(EventClass|Identifier|Metadata $filter, EventClass|Identifier|Metadata ...$filters)
    {
        $eventClasses = [];
        $identifiers = [];
        $metadata = [];
        foreach (array_values([$filter, ...$filters]) as $eachFilter) {
            match (true) {
                $eachFilter instanceof EventClass => $eventClasses = [...$eventClasses, ...$eachFilter->classes],
                $eachFilter instanceof Identifier => $identifiers[] = $eachFilter,
                $eachFilter instanceof Metadata => $metadata[] = $eachFilter,
            };
        }
        $this->eventClasses = $eventClasses;
        $this->identifiers = $identifiers;
        $this->metadata = $metadata;
    }

    /**
     * Returns a copy with another filter, combined with AND. The classes of a new EventClass filter join those of the
     * item, combined with OR.
     */
    #[NoDiscard]
    public function with(EventClass|Identifier|Metadata $filter): self
    {
        return match (true) {
            $filter instanceof EventClass => clone($this, ['eventClasses' => [...$this->eventClasses, ...$filter->classes]]),
            $filter instanceof Identifier => clone($this, ['identifiers' => [...$this->identifiers, $filter]]),
            $filter instanceof Metadata => clone($this, ['metadata' => [...$this->metadata, $filter]]),
        };
    }
}
