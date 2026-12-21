<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\EventBus\EventBusInterface;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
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
}
