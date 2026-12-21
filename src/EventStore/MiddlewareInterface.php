<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\SequencedEvents;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\Model\ModelInterface;

/**
 * A middleware receives every method of the event store, and passes the call to $next for the ones it does not need.
 */
interface MiddlewareInterface
{
    /**
     * @template T of ModelInterface
     * @param  class-string<T> $modelClass
     * @return T
     */
    public function loadModel(
        string $modelClass,
        NoEvents|AllEvents|Query $selection,
        ?int $onlyLatest,
        EventStoreInterface $next,
    ): ModelInterface;

    public function storeChanges(ModelInterface $model, EventStoreInterface $next): void;

    public function fetch(
        NoEvents|AllEvents|Query $selection,
        ?ReadOptions $options,
        EventStoreInterface $next,
    ): SequencedEvents;

    public function inspect(
        InspectorInterface $inspector,
        SequencePosition $after,
        int $pageSize,
        EventStoreInterface $next,
    ): void;
}
