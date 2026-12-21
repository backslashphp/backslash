<?php

declare(strict_types=1);

namespace Backslash\ProjectionStore;

use Backslash\Projection\ProjectionInterface;

/**
 * The last link of the projection store's middleware chain: keeps the unit of work, and writes it with the adapter at
 * commit.
 *
 * @internal
 */
final class TransactionalStore implements ProjectionStoreInterface
{
    private AdapterInterface $adapter;

    private UnitOfWork $unit;

    public function __construct(AdapterInterface $adapter)
    {
        $this->adapter = $adapter;
        $this->unit = new UnitOfWork();
    }

    public function getAdapter(): AdapterInterface
    {
        return $this->adapter;
    }

    public function find(string $id, string $class): ProjectionInterface
    {
        $change = $this->unit->getChange($id, $class);
        if ($change instanceof ProjectionInterface) {
            return $change;
        }
        if ($change instanceof ProjectionDescriptor) {
            throw ProjectionNotFoundException::forProjection($id, $class);
        }
        return $this->adapter->find($id, $class);
    }

    public function has(string $id, string $class): bool
    {
        $change = $this->unit->getChange($id, $class);
        return match (true) {
            $change instanceof ProjectionInterface => true,
            $change instanceof ProjectionDescriptor => false,
            default => $this->adapter->has($id, $class),
        };
    }

    public function store(ProjectionInterface $projection): void
    {
        $this->unit->store($projection);
    }

    public function remove(string $id, string $class): void
    {
        $this->unit->remove($id, $class);
    }

    public function purgeBy(string $class): void
    {
        $this->adapter->purgeBy($class);
    }

    public function purge(): void
    {
        $this->adapter->purge();
    }

    public function commit(): void
    {
        $this->adapter->commit($this->unit);
        $this->unit = new UnitOfWork();
    }

    public function rollback(): void
    {
        $this->unit = new UnitOfWork();
    }
}
