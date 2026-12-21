<?php

declare(strict_types=1);

namespace Backslash\ProjectionStore;

use Backslash\Projection\ProjectionInterface;

/**
 * Runs logic around the calls of the projection store, such as caching or logging. A middleware receives every
 * method, and passes the call to $next for the ones it does not need.
 */
interface MiddlewareInterface
{
    /**
     * @template T of ProjectionInterface
     * @param  class-string<T>             $class
     * @return T
     * @throws ProjectionNotFoundException If no projection of the class has this identifier.
     */
    public function find(string $id, string $class, ProjectionStoreInterface $next): ProjectionInterface;

    public function has(string $id, string $class, ProjectionStoreInterface $next): bool;

    public function store(ProjectionInterface $projection, ProjectionStoreInterface $next): void;

    public function remove(string $id, string $class, ProjectionStoreInterface $next): void;

    public function purgeBy(string $class, ProjectionStoreInterface $next): void;

    public function purge(ProjectionStoreInterface $next): void;

    public function commit(ProjectionStoreInterface $next): void;

    public function rollback(ProjectionStoreInterface $next): void;
}
