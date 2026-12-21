<?php

declare(strict_types=1);

namespace Backslash\ProjectionStore;

use Backslash\Projection\ProjectionInterface;

/**
 * Identifies a projection by its identifier and class, without the projection itself, for example to remove it.
 */
final readonly class ProjectionDescriptor
{
    public string $id;

    /** @var class-string<ProjectionInterface> */
    public string $class;

    /**
     * @param class-string<ProjectionInterface> $class
     */
    public function __construct(string $id, string $class)
    {
        $this->id = $id;
        $this->class = $class;
    }

    public static function fromProjection(ProjectionInterface $projection): self
    {
        return new self($projection->getId(), $projection::class);
    }

    /**
     * Returns a key unique to the identifier and class, to index projections.
     */
    public function getKey(): string
    {
        return $this->id . '-' . $this->class;
    }
}
