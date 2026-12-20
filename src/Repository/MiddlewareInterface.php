<?php

declare(strict_types=1);

namespace Backslash\Repository;

use Backslash\EventStore\Query\Query;
use Backslash\Model\ModelInterface;

interface MiddlewareInterface
{
    /**
     * @template T of ModelInterface
     * @param  class-string<T> $modelClass
     * @return T
     */
    public function loadModel(string $modelClass, ?Query $query, RepositoryInterface $next): ModelInterface;

    public function storeChanges(ModelInterface $model, RepositoryInterface $next): void;
}
