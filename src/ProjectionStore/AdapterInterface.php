<?php

declare(strict_types=1);

namespace Backslash\ProjectionStore;

use Backslash\Projection\ProjectionInterface;

/**
 * The storage of the projection store. Only committed projections reach it: the projection store keeps stored and
 * removed projections in a unit of work until commit().
 */
interface AdapterInterface
{
    /**
     * @template T of ProjectionInterface
     * @param  class-string<T>             $class
     * @return T
     * @throws ProjectionNotFoundException If no projection of the class has this identifier.
     */
    public function find(string $id, string $class): ProjectionInterface;

    public function has(string $id, string $class): bool;

    /**
     * Deletes every projection of the class, immediately.
     */
    public function purgeBy(string $class): void;

    /**
     * Writes the projections stored in the unit of work, and deletes the ones removed in it.
     */
    public function commit(UnitOfWork $unit): void;

    /**
     * Deletes every projection, immediately.
     */
    public function purge(): void;
}
