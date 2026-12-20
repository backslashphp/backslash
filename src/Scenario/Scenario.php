<?php

declare(strict_types=1);

namespace Backslash\Scenario;

use Backslash\CommandDispatcher\Dispatcher;
use Backslash\CommandDispatcher\DispatcherInterface;
use Backslash\EventBus\EventBus;
use Backslash\EventNameResolver\MatchingClassEventNameResolverAdapter;
use Backslash\EventStore\EventStore;
use Backslash\EventStore\EventStoreInterface;
use Backslash\Pdo\PdoProxy;
use Backslash\PdoEventStore\JsonEventSerializer;
use Backslash\PdoEventStore\JsonMetadataSerializer;
use Backslash\PdoEventStore\PdoEventStoreAdapter;
use Backslash\ProjectionStore\InMemoryProjectionStoreAdapter;
use Backslash\ProjectionStore\ProjectionStore;
use Backslash\Repository\AppendThenPublishAdapter;
use Backslash\Repository\Repository;
use Backslash\Repository\RepositoryInterface;
use PDO;
use Ramsey\Uuid\Uuid;
use RuntimeException;

final class Scenario
{
    private EventBus $eventBus;

    private DispatcherInterface $dispatcher;

    private EventStoreInterface $eventStore;

    private RepositoryInterface $repository;

    private ScenarioEventBusMiddleware $eventBusMiddleware;

    private ScenarioProjectionStoreMiddleware $projectionStoreMiddleware;

    private ProjectionStore $projectionStore;

    private EventPublishingMode $eventPublishingMode = EventPublishingMode::ALWAYS;

    public function __construct(
        ?EventBus $eventBus = null,
        ?DispatcherInterface $dispatcher = null,
        ?ProjectionStore $projectionStore = null,
        ?EventStoreInterface $eventStore = null,
        ?RepositoryInterface $repository = null,
    ) {
        $this->eventBus = $eventBus ?? new EventBus();
        $this->dispatcher = $dispatcher ?? new Dispatcher();
        if ($eventStore === null && !class_exists(Uuid::class)) {
            throw new RuntimeException(
                'Scenario requires ramsey/uuid when no event store is provided. '
                . 'Install it with "composer require --dev ramsey/uuid" or pass your own event store.',
            );
        }
        $eventNameResolver = new MatchingClassEventNameResolverAdapter();
        $this->eventStore = $eventStore ?? new EventStore(new PdoEventStoreAdapter(
            new PdoProxy(fn () => new PDO('sqlite::memory:')),
            $eventNameResolver,
            new JsonEventSerializer($eventNameResolver),
            new JsonMetadataSerializer(),
            fn () => Uuid::uuid4()->toString(),
        ));
        $this->eventBusMiddleware = new ScenarioEventBusMiddleware();
        $this->eventBus->addInnerMiddleware($this->eventBusMiddleware);
        $this->projectionStoreMiddleware = new ScenarioProjectionStoreMiddleware();
        $this->projectionStore = $projectionStore ?? new ProjectionStore(new InMemoryProjectionStoreAdapter());
        $this->projectionStore->addInnerMiddleware($this->projectionStoreMiddleware);
        $this->repository = $repository ?? new Repository(new AppendThenPublishAdapter($this->eventStore, $this->eventBus));
    }

    public function play(Play ...$plays): void
    {
        foreach ($plays as $play) {
            $play->run(
                $this->eventBus,
                $this->eventBusMiddleware,
                $this->eventStore,
                $this->dispatcher,
                $this->projectionStoreMiddleware,
                $this->repository,
                $this->eventPublishingMode,
            );
        }
    }

    /**
     * @deprecated Will be removed in Backslash 5.0, where events are always published in tests.
     */
    public function setEventPublishingMode(EventPublishingMode $mode): self
    {
        $this->eventPublishingMode = $mode;
        return $this;
    }
}
