<?php

declare(strict_types=1);

namespace Backslash\Repository;

use Backslash\EventStore\Query\Query;
use Backslash\Model\ModelInterface;

interface RepositoryInterface
{
    /**
     * @template T of ModelInterface
     * @param  class-string<T> $modelClass
     * @return T
     */
    public function loadModel(string $modelClass, ?Query $query): ModelInterface;

    public function storeChanges(ModelInterface $model): void;
}
