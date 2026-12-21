<?php

declare(strict_types=1);

namespace Backslash\ProjectionStore;

use Backslash\Projection\ProjectionInterface;

/**
 * Finds, stores and removes projections. Stored and removed projections form a unit of work: they are seen by the
 * following calls at once, but reach the storage only at commit(), and are forgotten at rollback().
 */
interface ProjectionStoreInterface
{
    /**
     * Returns the projection, as stored or removed in the unit of work if it was, or as committed otherwise.
     *
     * @template T of ProjectionInterface
     * @param  class-string<T>             $class
     * @return T
     * @throws ProjectionNotFoundException If no projection of the class has this identifier.
     */
    public function find(string $id, string $class): ProjectionInterface;

    /**
     * Tells whether a projection of the class has this identifier, taking the unit of work into account.
     */
    public function has(string $id, string $class): bool;

    /**
     * Adds the projection to the unit of work, replacing the one with the same identifier and class.
     */
    public function store(ProjectionInterface $projection): void;

    /**
     * Removes the projection in the unit of work.
     */
    public function remove(string $id, string $class): void;

    /**
     * Deletes every projection of the class from the storage, immediately: the unit of work is bypassed.
     */
    public function purgeBy(string $class): void;

    /**
     * Deletes every projection from the storage, immediately: the unit of work is bypassed.
     */
    public function purge(): void;

    /**
     * Writes the unit of work to the storage, then starts a new one.
     */
    public function commit(): void;

    /**
     * Forgets the unit of work, without writing anything.
     */
    public function rollback(): void;
}
