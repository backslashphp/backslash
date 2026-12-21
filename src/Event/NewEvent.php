<?php

declare(strict_types=1);

namespace Backslash\Event;

/**
 * An event recorded by a model and not yet written to the event store.
 */
final readonly class NewEvent
{
    public EventInterface $event;

    public Metadata $metadata;

    public function __construct(EventInterface $event, Metadata $metadata)
    {
        $this->event = $event;
        $this->metadata = $metadata;
    }
}
