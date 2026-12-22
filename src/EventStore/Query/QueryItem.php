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

    /** @var list<Tag> */
    public array $tags;

    /** @var list<Metadata> */
    public array $metadata;

    public function __construct(EventClass|Tag|Metadata $filter, EventClass|Tag|Metadata ...$filters)
    {
        $eventClasses = [];
        $tags = [];
        $metadata = [];
        foreach (array_values([$filter, ...$filters]) as $eachFilter) {
            match (true) {
                $eachFilter instanceof EventClass => $eventClasses = [...$eventClasses, ...$eachFilter->classes],
                $eachFilter instanceof Tag => $tags[] = $eachFilter,
                $eachFilter instanceof Metadata => $metadata[] = $eachFilter,
            };
        }
        $this->eventClasses = $eventClasses;
        $this->tags = $tags;
        $this->metadata = $metadata;
    }

    /**
     * Returns a copy with another filter, combined with AND. The classes of a new EventClass filter join those of the
     * item, combined with OR.
     */
    #[NoDiscard]
    public function with(EventClass|Tag|Metadata $filter): self
    {
        return match (true) {
            $filter instanceof EventClass => clone($this, ['eventClasses' => [...$this->eventClasses, ...$filter->classes]]),
            $filter instanceof Tag => clone($this, ['tags' => [...$this->tags, $filter]]),
            $filter instanceof Metadata => clone($this, ['metadata' => [...$this->metadata, $filter]]),
        };
    }
}
