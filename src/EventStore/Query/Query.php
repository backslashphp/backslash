<?php

declare(strict_types=1);

namespace Backslash\EventStore\Query;

use NoDiscard;

/**
 * A selection of events, following the Dynamic Consistency Boundary specification: its items combine with OR.
 * A query always has at least one item.
 */
final readonly class Query
{
    /** @var non-empty-list<QueryItem> */
    public array $items;

    public function __construct(EventClass|Identifier|Metadata $filter, EventClass|Identifier|Metadata ...$filters)
    {
        $this->items = [new QueryItem($filter, ...$filters)];
    }

    #[NoDiscard]
    public function or(EventClass|Identifier|Metadata $filter, EventClass|Identifier|Metadata ...$filters): self
    {
        return clone($this, ['items' => [...$this->items, new QueryItem($filter, ...$filters)]]);
    }
}
