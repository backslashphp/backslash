<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\Model\ModelInterface;
use InvalidArgumentException;

interface EventStoreInterface
{
    /**
     * Creates a model and replays the events of the selection on it, in chronological order. The selection and the
     * global head are remembered, to build the append condition when the changes are stored.
     *
     * @template T of ModelInterface
     * @param  class-string<T>          $modelClass
     * @param  int|null                 $onlyLatest Replays only the N most recent events of the selection.
     * @return T
     * @throws InvalidArgumentException If $onlyLatest is lower than 1.
     */
    public function loadModel(
        string $modelClass,
        NoEvents|AllEvents|Query $selection,
        ?int $onlyLatest = null,
    ): ModelInterface;
}
