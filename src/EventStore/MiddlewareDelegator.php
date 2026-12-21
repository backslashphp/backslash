<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\SequencedEvents;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\Model\ModelInterface;

/**
 * A link of the event store's middleware chain: passes each call to its middleware, with the next link.
 *
 * @internal
 */
final class MiddlewareDelegator implements EventStoreInterface
{
    private MiddlewareInterface $middleware;

    private EventStoreInterface $next;

    public function __construct(MiddlewareInterface $middleware, EventStoreInterface $next)
    {
        $this->middleware = $middleware;
        $this->next = $next;
    }

    public function loadModel(
        string $modelClass,
        NoEvents|AllEvents|Query $selection,
        ?int $onlyLatest = null,
    ): ModelInterface {
        return $this->middleware->loadModel($modelClass, $selection, $onlyLatest, $this->next);
    }

    public function storeChanges(ModelInterface $model): void
    {
        $this->middleware->storeChanges($model, $this->next);
    }

    public function fetch(NoEvents|AllEvents|Query $selection, ?ReadOptions $options = null): SequencedEvents
    {
        return $this->middleware->fetch($selection, $options, $this->next);
    }

    public function inspect(
        InspectorInterface $inspector,
        SequencePosition $after = new SequencePosition(0),
        int $pageSize = 500,
    ): void {
        $this->middleware->inspect($inspector, $after, $pageSize, $this->next);
    }
}
