<?php

declare(strict_types=1);

namespace Backslash\ProjectionStore;

use Backslash\Projection\ProjectionInterface;
use Generator;

interface AdapterInterface
{
    /**
     * @template T of ProjectionInterface
     * @param  class-string<T>             $class
     * @return T
     * @throws ProjectionNotFoundException
     */
    public function find(string $id, string $class): ProjectionInterface;

    /**
     * @deprecated Will be removed in Backslash 5.0. Build a dedicated list projection instead.
     */
    public function findBy(string $class): Generator;

    public function has(string $id, string $class): bool;

    public function purgeBy(string $class): void;

    public function commit(UnitOfWork $unit): void;

    public function purge(): void;
}
