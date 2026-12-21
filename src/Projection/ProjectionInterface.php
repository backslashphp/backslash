<?php

declare(strict_types=1);

namespace Backslash\Projection;

/**
 * A read model, updated by event handlers and persisted in the projection store.
 */
interface ProjectionInterface
{
    /**
     * Returns the identifier of the projection, unique among the projections of its class.
     */
    public function getId(): string;
}
