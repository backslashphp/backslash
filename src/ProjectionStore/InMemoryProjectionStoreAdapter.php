<?php

declare(strict_types=1);

namespace Backslash\ProjectionStore;

use Backslash\Projection\ProjectionInterface;

/**
 * Keeps projections in memory, as objects. Meant for tests and demos: no schema to create, and nothing survives the
 * process.
 */
final class InMemoryProjectionStoreAdapter implements AdapterInterface
{
    private array $projections = [];

    public function find(string $id, string $class): ProjectionInterface
    {
        $projection = $this->projections[$class][$id] ?? null;
        if (!$projection) {
            throw ProjectionNotFoundException::forProjection($id, $class);
        }
        return $projection;
    }

    public function has(string $id, string $class): bool
    {
        return isset($this->projections[$class][$id]);
    }

    public function purgeBy(string $class): void
    {
        unset($this->projections[$class]);
    }

    public function commit(UnitOfWork $unit): void
    {
        foreach ($unit->getStored() as $projection) {
            $class = $projection::class;
            $id = $projection->getId();
            $this->projections[$class][$id] = $projection;
        }
        foreach ($unit->getRemoved() as $descriptor) {
            unset($this->projections[$descriptor->getClass()][$descriptor->getId()]);
        }
    }

    public function purge(): void
    {
        $this->projections = [];
    }
}
