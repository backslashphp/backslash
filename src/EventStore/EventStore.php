<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Clock\SystemClock;
use Backslash\EventBus\EventBusInterface;
use Backslash\Event\SequencedEvents;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\MetadataProvider\EmptyMetadataProvider;
use Backslash\MetadataProvider\MetadataProviderInterface;
use Backslash\Model\ModelInterface;
use Psr\Clock\ClockInterface;

/**
 * Loads models and stores their changes, and reads committed events for consumers. Every call goes through the
 * middleware chain; the adapter is the only extension point of the storage.
 */
final class EventStore implements EventStoreInterface
{
    private AdapterInterface $adapter;

    private EventStoreCore $core;

    /** @var list<MiddlewareInterface> */
    private array $middlewares;

    private EventStoreInterface $chain;

    public function __construct(
        AdapterInterface $adapter,
        EventBusInterface $eventBus,
        ClockInterface $clock = new SystemClock(),
        MetadataProviderInterface $metadataProvider = new EmptyMetadataProvider(),
    ) {
        $this->adapter = $adapter;
        $this->core = new EventStoreCore($adapter, $eventBus, $clock, $metadataProvider);
        $this->middlewares = [];
        $this->chainMiddlewares();
    }

    /**
     * The adapter is reachable for what the facade does not offer, such as purge().
     */
    public function getAdapter(): AdapterInterface
    {
        return $this->adapter;
    }

    /**
     * Adds a middleware around the others: it runs first.
     */
    public function addMiddleware(MiddlewareInterface $middleware): void
    {
        $this->middlewares[] = $middleware;
        $this->chainMiddlewares();
    }

    /**
     * Adds a middleware inside the others, closest to the adapter: it runs last.
     */
    public function addInnerMiddleware(MiddlewareInterface $middleware): void
    {
        array_unshift($this->middlewares, $middleware);
        $this->chainMiddlewares();
    }

    /**
     * Returns the middlewares, from the innermost to the outermost.
     *
     * @return list<MiddlewareInterface>
     */
    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }

    public function loadModel(
        string $modelClass,
        NoEvents|AllEvents|Query $selection,
        ?int $onlyLatest = null,
    ): ModelInterface {
        return $this->chain->loadModel($modelClass, $selection, $onlyLatest);
    }

    public function storeChanges(ModelInterface $model): void
    {
        $this->chain->storeChanges($model);
    }

    public function fetch(NoEvents|AllEvents|Query $selection, ?ReadOptions $options = null): SequencedEvents
    {
        return $this->chain->fetch($selection, $options);
    }

    public function inspect(
        InspectorInterface $inspector,
        SequencePosition $after = new SequencePosition(0),
        int $pageSize = 500,
    ): void {
        $this->chain->inspect($inspector, $after, $pageSize);
    }

    private function chainMiddlewares(): void
    {
        $this->chain = array_reduce(
            $this->middlewares,
            fn (
                EventStoreInterface $carry,
                MiddlewareInterface $item,
            ): EventStoreInterface => new MiddlewareDelegator($item, $carry),
            $this->core,
        );
    }
}
