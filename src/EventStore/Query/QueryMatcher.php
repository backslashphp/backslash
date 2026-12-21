<?php

declare(strict_types=1);

namespace Backslash\EventStore\Query;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata as EventMetadata;

/**
 * Tells whether an event matches a selection, in memory, with the same semantics as the SQL of the event store:
 * items combine with OR, filters of an item combine with AND.
 *
 * Classes are compared by their fully qualified name, without an event name resolver. Identifiers and metadata are
 * compared byte for byte, like "=" on a TEXT column in SQLite.
 */
final class QueryMatcher
{
    public function matches(NoEvents|AllEvents|Query $selection, EventInterface $event, EventMetadata $metadata): bool
    {
        return match (true) {
            $selection instanceof NoEvents => false,
            $selection instanceof AllEvents => true,
            $selection instanceof Query => $this->matchesQuery($selection, $event, $metadata),
        };
    }

    private function matchesQuery(Query $query, EventInterface $event, EventMetadata $metadata): bool
    {
        $identifiers = $event->getIdentifiers()->toArray();
        foreach ($query->items as $item) {
            if ($this->matchesItem($item, $event::class, $identifiers, $metadata)) {
                return true;
            }
        }
        return false;
    }

    /** @param array<string, string|list<string>> $identifiers */
    private function matchesItem(QueryItem $item, string $eventClass, array $identifiers, EventMetadata $metadata): bool
    {
        if ($item->eventClasses !== [] && !in_array($eventClass, $item->eventClasses, true)) {
            return false;
        }
        foreach ($item->identifiers as $identifier) {
            if (!in_array($identifier->value, (array) ($identifiers[$identifier->name] ?? []), true)) {
                return false;
            }
        }
        foreach ($item->metadata as $filter) {
            if ($metadata->get($filter->name) !== $filter->value) {
                return false;
            }
        }
        return true;
    }
}
