<?php

declare(strict_types=1);

namespace Backslash\Event;

/**
 * A fact that happened in the domain. Events are immutable: once recorded, they are never changed.
 */
interface EventInterface
{
    /**
     * Returns the identifiers of the entities the event concerns. Queries select events by these identifiers, so
     * they define which consistency boundaries the event belongs to. The event store indexes them when the event is
     * appended, but never reads them back: they are always computed from the payload.
     */
    public function getIdentifiers(): Identifiers;

    /**
     * Transforms the event payload to an array using only PHP scalar types.
     */
    public function toArray(): array;

    /**
     * Rebuilds the event from the array returned by toArray().
     */
    public static function fromArray(array $data): self;
}
