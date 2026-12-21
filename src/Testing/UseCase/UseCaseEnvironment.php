<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase;

use Backslash\CommandDispatcher\DispatcherInterface;
use Backslash\EventStore\EventStoreInterface;

/**
 * What use cases run with: the application's dispatcher and event store, and the tracing middlewares.
 *
 * @internal
 */
final readonly class UseCaseEnvironment
{
    public DispatcherInterface $dispatcher;

    public EventStoreInterface $eventStore;

    public UseCaseEventBusMiddleware $eventBusMiddleware;

    public UseCaseProjectionStoreMiddleware $projectionStoreMiddleware;

    public function __construct(
        DispatcherInterface $dispatcher,
        EventStoreInterface $eventStore,
        UseCaseEventBusMiddleware $eventBusMiddleware,
        UseCaseProjectionStoreMiddleware $projectionStoreMiddleware,
    ) {
        $this->dispatcher = $dispatcher;
        $this->eventStore = $eventStore;
        $this->eventBusMiddleware = $eventBusMiddleware;
        $this->projectionStoreMiddleware = $projectionStoreMiddleware;
    }
}
