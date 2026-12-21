<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\PendingEvent;
use Backslash\Event\RecordedEvent;
use Backslash\Event\RecordedEventStream;
use Backslash\Event\SequencedEvents;
use Backslash\EventBus\EventBusInterface;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\EventStore\Query\QueryMatcher;
use Backslash\MetadataProvider\MetadataProviderInterface;
use Backslash\Model\ModelInterface;
use InvalidArgumentException;
use Psr\Clock\ClockInterface;
use WeakMap;

/**
 * @internal The last link of the middleware chain of EventStore, where the logic of the event store lives.
 */
final class EventStoreCore implements EventStoreInterface
{
    private AdapterInterface $adapter;

    private EventBusInterface $eventBus;

    private ClockInterface $clock;

    private MetadataProviderInterface $metadataProvider;

    private QueryMatcher $matcher;

    /**
     * Selection and global head remembered at load time, per model instance. A WeakMap releases an entry with its
     * model, so that another object can never inherit the append condition of a released model.
     *
     * @var WeakMap<ModelInterface, array{0: NoEvents|AllEvents|Query, 1: SequencePosition}>
     */
    private WeakMap $loaded;

    public function __construct(
        AdapterInterface $adapter,
        EventBusInterface $eventBus,
        ClockInterface $clock,
        MetadataProviderInterface $metadataProvider,
    ) {
        $this->adapter = $adapter;
        $this->eventBus = $eventBus;
        $this->clock = $clock;
        $this->metadataProvider = $metadataProvider;
        $this->matcher = new QueryMatcher();
        $this->loaded = new WeakMap();
    }

    public function loadModel(
        string $modelClass,
        NoEvents|AllEvents|Query $selection,
        ?int $onlyLatest = null,
    ): ModelInterface {
        if ($onlyLatest !== null && $onlyLatest < 1) {
            throw new InvalidArgumentException(sprintf('onlyLatest must be at least 1, got %d.', $onlyLatest));
        }

        $read = $this->adapter->readForDecision($selection, $onlyLatest);
        // The most recent events are read backwards: the model always replays them in chronological order.
        $events = $onlyLatest !== null ? array_reverse($read->events->events) : $read->events->events;

        $model = new $modelClass();
        $model->setMetadataProvider($this->metadataProvider);
        foreach ($events as $event) {
            $model->applyEvent($event->event, $event->metadata);
        }
        $this->loaded[$model] = [$selection, $read->head];
        return $model;
    }

    public function storeChanges(ModelInterface $model): void
    {
        if (!isset($this->loaded[$model])) {
            throw ModelNotLoadedException::forModel($model);
        }
        [$selection, $head] = $this->loaded[$model];

        $newEvents = $model->getChanges();
        if (!$selection instanceof NoEvents) {
            foreach ($newEvents as $newEvent) {
                if (!$this->matcher->matches($selection, $newEvent->event, $newEvent->metadata)) {
                    throw EventNotCoveredException::forEvent($newEvent->event, $model);
                }
            }
        }

        // One time for the whole decision: its events are written together.
        $pendingEvents = $this->adapter->append($newEvents, $this->clock->now(), new AppendCondition($selection, $head));
        if (count($pendingEvents) !== count($newEvents)) {
            throw UnexpectedAppendResultException::forCount($this->adapter, count($newEvents), count($pendingEvents));
        }
        $model->clearChanges();
        unset($this->loaded[$model]);

        // Until the event bus receives PendingEvents (step 7 of the 5.0 plan), they are published as a stream.
        $this->eventBus->publish(new RecordedEventStream(...array_map(
            fn (PendingEvent $event): RecordedEvent => RecordedEvent::create($event->event, $event->metadata, $event->time),
            $pendingEvents->events,
        )));
    }

    public function fetch(NoEvents|AllEvents|Query $selection, ?ReadOptions $options = null): SequencedEvents
    {
        return $this->adapter->fetch($selection, $options ?? ReadOptions::forward());
    }

    /**
     * Reads the adapter directly, page after page: the middlewares of fetch() do not see the pages of inspect().
     */
    public function inspect(
        InspectorInterface $inspector,
        SequencePosition $after = new SequencePosition(0),
        int $pageSize = 500,
    ): void {
        if ($pageSize < 1) {
            throw new InvalidArgumentException(sprintf('The page size must be at least 1, got %d.', $pageSize));
        }
        $selection = $inspector->getQuery();
        do {
            $events = $this->adapter->fetch($selection, ReadOptions::forward($after, $pageSize));
            foreach ($events as $event) {
                $inspector->inspect($event);
            }
            $after = $events->last()?->position ?? $after;
        } while (count($events) === $pageSize);
    }
}
