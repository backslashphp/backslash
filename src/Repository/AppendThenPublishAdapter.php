<?php

declare(strict_types=1);

namespace Backslash\Repository;

use Backslash\Event\NewEvent;
use Backslash\Event\RecordedEvent;
use Backslash\Event\RecordedEventStream;
use Backslash\EventBus\EventBusInterface;
use Backslash\EventStore\EventStoreInterface;
use Backslash\EventStore\Query\Query;
use Backslash\Model\ModelInterface;
use DateTimeImmutable;
use WeakMap;

final class AppendThenPublishAdapter implements AdapterInterface
{
    private EventStoreInterface $eventStore;

    private EventBusInterface $eventBus;

    /**
     * Query and highest sequence remembered at load time, per model instance. A WeakMap releases an entry with its
     * model, so that another object can never inherit the concurrency check of a released model.
     *
     * @var WeakMap<ModelInterface, array{0: ?Query, 1: int}>
     */
    private WeakMap $loaded;

    public function __construct(EventStoreInterface $eventStore, EventBusInterface $eventBus)
    {
        $this->eventStore = $eventStore;
        $this->eventBus = $eventBus;
        $this->loaded = new WeakMap();
    }

    /**
     * @template T of ModelInterface
     * @param  class-string<T> $modelClass
     * @return T
     */
    public function loadModel(string $modelClass, ?Query $query): ModelInterface
    {
        $storedEvents = $this->eventStore->fetch($query);
        /** @var ModelInterface $model */
        $model = new $modelClass();
        foreach ($storedEvents as $recordedEvent) {
            $model->applyEvent($recordedEvent->getEvent(), $recordedEvent->getMetadata());
        }
        $this->loaded[$model] = [$query, $storedEvents->getHighestSequence()];
        return $model;
    }

    public function storeChanges(ModelInterface $model): void
    {
        if (!isset($this->loaded[$model])) {
            throw ModelNotLoadedException::forModel($model);
        }
        [$query, $expectedSequence] = $this->loaded[$model];
        $recordTime = new DateTimeImmutable();
        $newEvents = new RecordedEventStream(...array_map(
            fn (NewEvent $newEvent): RecordedEvent => RecordedEvent::create($newEvent->event, $newEvent->metadata, $recordTime),
            $model->getChanges()->events,
        ));
        $model->clearChanges();
        $this->eventStore->append($newEvents, $query, $expectedSequence);
        $this->eventBus->publish($newEvents);
        unset($this->loaded[$model]);
    }
}
