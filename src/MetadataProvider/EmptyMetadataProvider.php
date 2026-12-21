<?php

declare(strict_types=1);

namespace Backslash\MetadataProvider;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;

/**
 * Provides empty metadata. It is the default provider, and the innermost one when providers are decorated.
 */
final class EmptyMetadataProvider implements MetadataProviderInterface
{
    public function provide(EventInterface $event): Metadata
    {
        return new Metadata();
    }
}
