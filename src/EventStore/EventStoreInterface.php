<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\SequencedEvents;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\Model\ModelInterface;
use InvalidArgumentException;

/**
 * Loads models for a decision, stores their changes and reads committed events. Applications depend on this interface,
 * implemented by the EventStore facade.
 */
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

    /**
     * Checks that the selection of the model covers every recorded event, appends them with the append condition
     * remembered at load time, then publishes them. The model must be loaded again for a new decision.
     *
     * @throws ModelNotLoadedException  If the model was not loaded by the event store, or was already stored.
     * @throws EventNotCoveredException If a recorded event does not match the selection of the model.
     * @throws ConcurrencyException     If an event of the selection was appended since the model was loaded.
     */
    public function storeChanges(ModelInterface $model): void;

    /**
     * Reads committed events, each with its position, at once. Without options, the whole selection is read in
     * order: pass a limit to read a large volume by pages.
     */
    public function fetch(NoEvents|AllEvents|Query $selection, ?ReadOptions $options = null): SequencedEvents;

    /**
     * Passes every committed event of the inspector's selection to the inspector, in order, reading them by pages.
     * The call returns once the whole selection has been inspected.
     *
     * @param  SequencePosition         $after Exclusive: resumes after the last position an inspector processed.
     * @throws InvalidArgumentException If $pageSize is lower than 1.
     */
    public function inspect(
        InspectorInterface $inspector,
        SequencePosition $after = new SequencePosition(0),
        int $pageSize = 500,
    ): void;
}
