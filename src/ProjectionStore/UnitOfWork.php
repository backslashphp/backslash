<?php

declare(strict_types=1);

namespace Backslash\ProjectionStore;

use Backslash\Projection\ProjectionInterface;

/**
 * The projections stored and removed since the last commit or rollback. A projection is either stored or removed:
 * storing it cancels its removal, and removing it cancels its storage. Adapters receive it at commit.
 */
final class UnitOfWork
{
    /** @var array<string, ProjectionInterface|ProjectionDescriptor> */
    private array $changes = [];

    public function store(ProjectionInterface $projection): void
    {
        $this->changes[ProjectionDescriptor::fromProjection($projection)->key] = $projection;
    }

    public function remove(string $id, string $class): void
    {
        $descriptor = new ProjectionDescriptor($id, $class);
        $this->changes[$descriptor->key] = $descriptor;
    }

    /**
     * Returns the projection if it was stored, its descriptor if it was removed, or null if it did not change.
     */
    public function getChange(string $id, string $class): ProjectionInterface|ProjectionDescriptor|null
    {
        return $this->changes[new ProjectionDescriptor($id, $class)->key] ?? null;
    }

    /** @return list<ProjectionInterface> */
    public function getStored(): array
    {
        return array_values(array_filter(
            $this->changes,
            fn (ProjectionInterface|ProjectionDescriptor $change): bool => $change instanceof ProjectionInterface,
        ));
    }

    /** @return list<ProjectionDescriptor> */
    public function getRemoved(): array
    {
        return array_values(array_filter(
            $this->changes,
            fn (ProjectionInterface|ProjectionDescriptor $change): bool => $change instanceof ProjectionDescriptor,
        ));
    }
}
