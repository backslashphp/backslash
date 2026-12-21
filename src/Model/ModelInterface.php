<?php

declare(strict_types=1);

namespace Backslash\Model;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;
use Backslash\Event\NewEvents;
use Backslash\MetadataProvider\MetadataProviderInterface;

/**
 * A model is created by the event store with `new $modelClass()`, without arguments.
 */
interface ModelInterface
{
    /**
     * Receives the provider of the metadata of new events. The event store calls it when it creates the model, before
     * the replay. A model that records its events without a provider may ignore it.
     */
    public function setMetadataProvider(MetadataProviderInterface $metadataProvider): void;

    /**
     * Applies one past event to the model's state, during the replay.
     */
    public function applyEvent(EventInterface $event, Metadata $metadata): void;

    /**
     * Returns the events recorded since the model was created, in the order they were recorded.
     */
    public function getChanges(): NewEvents;

    /**
     * Forgets the events recorded since the model was created.
     */
    public function clearChanges(): void;
}
