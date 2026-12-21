---
title: "Rebuilding Projections"
weight: 1
---

Rebuilding projections is a routine task in event-sourced applications. This capability allows you to reconstruct read
models from scratch by replaying the complete event history.

Backslash does not provide a built-in component specifically for rebuilding projections; each application has unique
requirements and should implement rebuilding according to its specific needs. However, Backslash provides essential
tools that facilitate the rebuild process, such as the `EventPublishingInspector` for replaying events, the
`ProjectionStore` for managing projection lifecycle, and the `EventBus` for routing events to projectors.

## Understanding when to rebuild

Rebuild projections when:

- **Creating new projections**: New read models need historical data from existing events
- **Modifying projection logic**: Changes to how projections interpret events require rebuilding with the updated logic
- **Optimizing projection structure**: Performance improvements or schema changes necessitate reconstruction
- **Fixing projection bugs**: Corrected projector logic must be applied to all historical events
- **Migrating projection storage**: Moving projections to different storage systems requires rebuilding in the new
  location

## Treating projections as disposable

Because events are the source of truth, projections are disposable and easily reconstructed. Events represent what
actually happened in your system; projections are merely interpretations of those events. While projections may
occasionally contain errors due to bugs in projector logic, events always tell the truth.

This fundamental principle means you can confidently delete and rebuild projections whenever needed. The ability to
rebuild projections is what makes CQRS practical for evolving systems.

## Distinguishing projectors from processors

Before rebuilding, understand the critical difference between two types of event handlers:

**Projectors** update projections by reading events and storing read models. They are idempotent and side-effect-free
beyond projection updates. Examples include:

- Building course lists from `CourseDefinedEvent`
- Updating student enrollments from `StudentSubscribedToCourseEvent`
- Maintaining dashboard metrics from various events

**Processors** trigger side effects like sending notifications, calling external APIs, or publishing to message queues.
They should not execute during rebuilds. Examples include:

- Sending confirmation emails when students subscribe to courses
- Notifying external systems of state changes
- Publishing events to message brokers

During rebuilds, register only projectors; never register processors. Processors should execute only once when events
first occur, not during historical replays.

## Understanding inspection

Normal operations use `loadModel()` and `storeChanges()`. Rebuilding goes through every committed event with
`inspect()`, which passes the events of a selection, one at a time and in order, to an inspector.

The `EventPublishingInspector` is an inspector that publishes each event again on an `EventBus`:

```php
use Backslash\EventPublishingInspection\EventPublishingInspector;

$inspector = new EventPublishingInspector($eventBus);
$eventStore->inspect($inspector);
```

This replays every event in the event store, triggering all registered event handlers as if the events were just
published. Handlers receive the same `PendingEvent` envelopes as when the events were first published, with their
original metadata and time: the same projectors serve both purposes. The metadata provider is not involved, since it is
only called when a model records a new event.

`inspect()` reads the event store by pages of 500 events, so memory stays bounded whatever the size of the event store.
The page size can be changed with the `pageSize` argument.

## Filtering events during replay

The `EventPublishingInspector` optionally accepts a selection as its second constructor argument to replay only a
subset of the events. This is particularly useful when rebuilding a single projector; you can pass a query that selects
only events relevant to that projector:

```php
use Backslash\EventPublishingInspection\EventPublishingInspector;
use Backslash\EventStore\Query\EventClass;
use Backslash\EventStore\Query\Query;

// Define which events the projector needs
$relevantEvents = [
    CourseDefinedEvent::class,
    CourseCapacityChangedEvent::class,
    StudentSubscribedToCourseEvent::class,
];

// Create a query filtering for these events only
$query = new Query(EventClass::in(...$relevantEvents));

// The inspector will only replay these specific events
$inspector = new EventPublishingInspector($eventBus, $query);
$eventStore->inspect($inspector);
```

Without a selection, the inspector replays every event (`new AllEvents()`). When rebuilding all projections, omit the
selection; when rebuilding specific projections, use `EventClass::in()` to filter for only the necessary events.

## Tracking rebuild progress

The `EventPublishingInspector` optionally accepts `before` and `after` closures, called before and after each event is
published. They receive the `SequencedEvent`, with its position in the event store:

```php
use Backslash\Event\SequencedEvent;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\ReadOptions;

$lastPosition = $eventStore->fetch(new AllEvents(), ReadOptions::backwards(limit: 1))->first()?->position->value ?? 0;

$before = function (SequencedEvent $event) use ($lastPosition): void {
    echo sprintf(
        "Processing event %d/%d: %s\n",
        $event->position->value,
        $lastPosition,
        $event->event::class,
    );
};

$after = function (SequencedEvent $event): void {
    // Log completion, update progress bar, etc.
};

$inspector = new EventPublishingInspector($eventBus, $query, $before, $after);
$eventStore->inspect($inspector);
```

These callbacks are particularly useful for outputting progress to the console, calculating completion percentages, or
logging rebuild metrics.

## Resuming after a crash

A long rebuild can be resumed where it stopped. Commit the projections regularly, and save with them the position of
the last event they include, the checkpoint. After a crash, pass the checkpoint to `inspect()`: only the following
events are replayed.

```php
$checkpoint = $checkpointStore->load('rebuild'); // SequencePosition, 0 at the start
$processed = 0;

$saveProgress = function (SequencePosition $position) use ($projectionStore, $checkpointStore): void {
    $checkpointStore->save('rebuild', $position); // in the same transaction as the projections
    $projectionStore->commit();
};

$after = function (SequencedEvent $event) use ($saveProgress, &$processed, &$checkpoint): void {
    $checkpoint = $event->position;
    if (++$processed % 1000 === 0) {
        $saveProgress($checkpoint);
    }
};

$eventStore->inspect(new EventPublishingInspector($eventBus, after: $after), after: $checkpoint);
$saveProgress($checkpoint); // the last events
```

`after` is exclusive: pass the position of the last event already processed. The checkpoint must move with the
projections, ideally in the same transaction; with the SQLite adapters, the checkpoint can be a projection like any
other. A checkpoint ahead of the projections skips events on resume; a checkpoint behind them replays events on
projections that already include them, which double counts in a projector that is not idempotent.

---

## The serial rebuild process

Rebuilding follows these steps:

1. **Bootstrap the application** with only projectors registered; exclude all processors to prevent side effects
2. **Delete existing projections** by calling `purge()` on the `ProjectionStore`; when rebuilding a single projection
   type, call `purgeBy(ProjectionClass::class)` instead to delete only that projection's instances
3. **Load all events chronologically** from the event store and publish them to the EventBus using the
   `EventPublishingInspector`
4. **Commit rebuilt projections** by calling `commit()` on the ProjectionStore

The serial approach processes events sequentially, looping through all events one after the other in a single PHP
process. Here's a complete serial rebuild implementation:

```php
<?php

declare(strict_types=1);

use Backslash\EventBus\EventBus;
use Backslash\EventStore\EventStoreInterface;
use Backslash\ProjectionStore\ProjectionStoreInterface;
use Backslash\EventPublishingInspection\EventPublishingInspector;
use Demo\UI\Projection\CourseList\CourseListProjector;
use Demo\UI\Projection\StudentList\StudentListProjector;
use Psr\Container\ContainerInterface;

/** @var ContainerInterface $container */
$container = require __DIR__ . '/../bootstrap.php';

/** @var EventStoreInterface $eventStore */
$eventStore = $container->get(EventStoreInterface::class);

/** @var ProjectionStoreInterface $projectionStore */
$projectionStore = $container->get(ProjectionStoreInterface::class);

// Create a dedicated EventBus with only projectors
$eventBus = new EventBus();

// Register projectors (not processors)
$courseListProjector = new CourseListProjector($projectionStore);
$studentListProjector = new StudentListProjector($projectionStore);

$eventBus->subscribe(CourseDefinedEvent::class, $courseListProjector);
$eventBus->subscribe(CourseCapacityChangedEvent::class, $courseListProjector);
$eventBus->subscribe(StudentSubscribedToCourseEvent::class, $courseListProjector);
$eventBus->subscribe(StudentUnsubscribedFromCourseEvent::class, $courseListProjector);
$eventBus->subscribe(StudentRegisteredEvent::class, $courseListProjector);

$eventBus->subscribe(CourseDefinedEvent::class, $studentListProjector);
$eventBus->subscribe(StudentRegisteredEvent::class, $studentListProjector);
$eventBus->subscribe(StudentSubscribedToCourseEvent::class, $studentListProjector);
$eventBus->subscribe(StudentUnsubscribedFromCourseEvent::class, $studentListProjector);

// Step 1: Purge existing projections
$projectionStore->purge();
$projectionStore->commit();

echo "Purged existing projections\n";

// Step 2: Replay all events
$inspector = new EventPublishingInspector($eventBus);
$eventStore->inspect($inspector);

echo "Replayed all events\n";

// Step 3: Commit rebuilt projections
$projectionStore->commit();

echo "Rebuild complete\n";
```

This serial approach is effective for getting started but processes events sequentially in a single PHP process.

## Implementing parallel rebuilds

For large event stores, parallel rebuilding improves performance by running each projector in a separate PHP process.
This approach reduces memory consumption and CPU usage by distributing work across multiple workers.

One suggested parallel rebuild strategy involves two scripts:

**Main coordinator script** that:

- Deletes all existing projections
- Loops through all projectors
- Launches a background process for each projector, passing the projector class name as an argument
- Waits for all background processes to complete

**Worker script** that:

- Receives the projector class name as an argument
- Determines which events the projector is interested in
- Creates a query filtering for those specific events using `EventClass::in()`
- Uses the `EventPublishingInspector` with this query to replay only the relevant events
- Creates a dedicated EventBus and registers only that projector
- Instructs the event store to inspect using this inspector
- Commits the rebuilt projections for that projector only

This approach allows each projector to process only its relevant events independently, enabling true parallel execution
where multiple projectors rebuild simultaneously in separate PHP processes.

Each worker performs its own `commit()`, ensuring that projections are persisted independently.

**Important**: This parallel method requires projectors to be fully autonomous. Projectors must not depend on
projections built by other projectors, as those projections may not be available when needed during concurrent
execution. Each projector should derive all necessary information solely from events. When projectors are autonomous,
there is no risk of conflicts between workers since each projector manages distinct projections.

---

## Filtering events for parallel rebuilds

When implementing the worker script, use the `EventPublishingInspector` with a query to replay only events relevant to
the specific projector. Adding a static method to each projector that returns its subscribed events simplifies worker
scripts and centralizes event subscription knowledge:

```php
class CourseListProjector implements EventHandlerInterface
{
    use EventHandlerTrait;

    public static function getSubscribedEvents(): array
    {
        return [
            CourseDefinedEvent::class,
            CourseCapacityChangedEvent::class,
            StudentSubscribedToCourseEvent::class,
            StudentUnsubscribedFromCourseEvent::class,
        ];
    }

    // Handler methods...
}
```

The worker script can then call this method to determine which events to load:

```php
use Backslash\EventStore\Query\EventClass;
use Backslash\EventStore\Query\Query;
use Backslash\EventPublishingInspection\EventPublishingInspector;

// Worker receives projector class name as argument
$projectorClass = $argv[1]; // e.g., CourseListProjector::class

// Get subscribed events from projector
$eventClasses = $projectorClass::getSubscribedEvents();

// Create query to filter for relevant events only
$query = new Query(EventClass::in(...$eventClasses));

// Create and register projector
$eventBus = new EventBus();
$projector = new $projectorClass($projectionStore);

foreach ($eventClasses as $eventClass) {
    $eventBus->subscribe($eventClass, $projector);
}

// Create the inspector with the filtering query
$inspector = new EventPublishingInspector($eventBus, $query);

// Replay only the filtered events
$eventStore->inspect($inspector);

// Commit the rebuilt projections
$projectionStore->commit();
```

This pattern ensures each worker processes only its necessary events, avoiding unnecessary event handling and improving
rebuild performance. The inspector's query guarantees that only relevant events are replayed through the
EventBus.

---

## Best practices

**Make the application unavailable during rebuilds.** The application should not be accessible while rebuilding
projections to prevent inconsistent reads and potential data corruption. For live rebuilds without downtime, rebuild
projections in separate storage and ensure new events created during the rebuild are processed after completion; this
requires careful orchestration and is beyond the scope of basic rebuilds.

**Separate projectors from processors.** Maintain clear boundaries between event handlers that update projections and
those that trigger side effects; this separation is essential for safe rebuilds.

**Test rebuild logic before production.** Verify your rebuild implementation works correctly on a copy of production
data before executing against live projections.

**Schedule rebuilds during maintenance windows.** Rebuilding can be resource-intensive for large event stores; schedule
rebuilds during low-traffic periods to minimize impact.

**Monitor rebuild progress.** For large event stores, add logging to track rebuild progress and identify potential
issues early; consider logging after every N events processed.

**Use selective rebuilds when possible.** Rebuild only affected projections rather than all projections to save time and
resources; create temporary EventBus instances with only the necessary projectors, and call
`$projectionStore->purgeBy(ProjectionClass::class)` to delete only the instances of that projection instead of calling
`purge()`.

**Consider parallel rebuilds for scale.** As your event store grows, parallel rebuilds become increasingly valuable for
reducing rebuild time and resource consumption.

**Backup before rebuilding.** Consider backing up projection data before rebuilding in case you need to roll back; this
is especially important for production systems.

**Keep projectors idempotent.** Design projectors to produce the same result regardless of how many times events are
replayed; this ensures reliable rebuilding and recovery.

**Document your rebuild process.** Maintain clear documentation of your rebuild procedures, including when to rebuild,
how to execute rebuilds, and expected duration for different projection sets.
