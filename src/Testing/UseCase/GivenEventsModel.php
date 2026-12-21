<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;
use Backslash\Event\NewEvent;
use Backslash\Event\NewEvents;
use Backslash\MetadataProvider\MetadataProviderInterface;
use Backslash\Model\ModelInterface;

/**
 * Writes the events of given() through the event store, as they are: its changes are the events it receives, without
 * record() and without the metadata provider.
 *
 * @internal
 */
final class GivenEventsModel implements ModelInterface
{
    /** @var list<NewEvent> */
    private array $changes = [];

    public function setMetadataProvider(MetadataProviderInterface $metadataProvider): void
    {
    }

    public function applyEvent(EventInterface $event, Metadata $metadata): void
    {
    }

    public function add(NewEvent ...$events): void
    {
        array_push($this->changes, ...$events);
    }

    public function getChanges(): NewEvents
    {
        return new NewEvents(...$this->changes);
    }

    public function clearChanges(): void
    {
        $this->changes = [];
    }
}
