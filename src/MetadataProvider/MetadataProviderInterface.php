<?php

declare(strict_types=1);

namespace Backslash\MetadataProvider;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;

/**
 * Provides the metadata of a new event, when the model records it. Providers compose by decoration: each one calls
 * the provider it wraps, then adds its own metadata.
 */
interface MetadataProviderInterface
{
    /**
     * Returns the metadata to store with the event.
     */
    public function provide(EventInterface $event): Metadata;
}
