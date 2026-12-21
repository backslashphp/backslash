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

    /** A key unique to the identifier and class, to index projections. */
    public string $key;

    /**
     * @param class-string<ProjectionInterface> $class
     */
    public function __construct(string $id, string $class)
    {
        $this->id = $id;
        $this->class = $class;
        $this->key = $id . '-' . $class;
    }

    public static function fromProjection(ProjectionInterface $projection): self
    {
        return new self($projection->getId(), $projection::class);
    }
}
