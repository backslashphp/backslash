---
title: "Building Models"
weight: 6
---

Models are decision-making components that encapsulate domain logic. They are rebuilt from events and record new events
when business rules are satisfied.

## Loading and storing models

Models are loaded and stored through the `EventStore`. It is responsible for:

- Reading the events matching a query
- Creating the model and replaying those events into it
- Checking that the new events recorded by the model match the query
- Appending the new events, unless an event matching the query was stored since the model was loaded
- Publishing the new events to the `EventBus`

You'll use the `EventStore` in command handlers like this:

```php
// Load a model using a query
$model = $eventStore->loadModel(ModelClass::class, $query);

// Execute business logic
$model->makeDecision();

// Persist and publish changes
$eventStore->storeChanges($model);
```

Each call to `loadModel()` reads the event store and returns a new instance. A model is stored once: to make another
decision, load it again.

## Creating model classes

Models extend `AbstractModel`, which implements `ModelInterface`:

```php
interface ModelInterface
{
    public function setMetadataProvider(MetadataProviderInterface $metadataProvider): void;
    public function applyEvent(EventInterface $event, Metadata $metadata): void;
    public function getChanges(): NewEvents;
    public function clearChanges(): void;
}
```

These methods allow the `EventStore` to:

- Give the model the provider of the metadata of its new events with `setMetadataProvider()`
- Replay past events into the model with `applyEvent()`
- Retrieve the new events recorded by the model with `getChanges()`
- Clear the recorded events after they are stored with `clearChanges()`

The `EventStore` creates models with `new $modelClass()`: a model's constructor takes no required argument.

Here's an example of a model extending `AbstractModel`:

```php
use Backslash\Model\AbstractModel;

class CourseCapacityModel extends AbstractModel
{
    private ?string $courseId = null;
    private int $capacity = 0;
    private bool $defined = false;

    public function change(int $newCapacity): void
    {
        if (!$this->defined) {
            throw new CourseNotDefinedException();
        }

        if ($newCapacity === $this->capacity) {
            return; // Idempotent
        }

        $this->record(new CourseCapacityChangedEvent(
            courseId: $this->courseId,
            old: $this->capacity,
            new: $newCapacity
        ));
    }

    protected function applyCourseDefinedEvent(CourseDefinedEvent $event): void
    {
        $this->courseId = $event->courseId;
        $this->capacity = $event->capacity;
        $this->defined = true;
    }

    protected function applyCourseCapacityChangedEvent(
        CourseCapacityChangedEvent $event
    ): void {
        $this->capacity = $event->new;
    }
}
```

## Replaying events with apply methods

Apply methods rebuild the model's state from events. They follow the naming pattern `apply{EventClassName}`:

```php
protected function applyCourseCapacityChangedEvent(
    CourseCapacityChangedEvent $event
): void {
    $this->capacity = $event->new;
}
```

Apply methods are invoked automatically during event replay, always in chronological order. They update internal
state based on event data without performing validation or business logic. Think of them as pure state transitions.

An apply method may take the event's metadata as a second parameter, when its state depends on it:

```php
protected function applyCourseDefinedEvent(CourseDefinedEvent $event, Metadata $metadata): void
{
    $this->courseId = $event->courseId;
    $this->definedBy = $metadata->get('userId');
}
```

A model never sees when an event was stored or at which position: a decision depends on the facts, not on their
storage.

## Creating decision methods

Public methods enforce business rules. They inspect internal state, validate input, check for idempotency, and record
new events using `$this->record()` when rules are satisfied:

```php
public function change(int $newCapacity): void
{
    // Validate preconditions
    if (!$this->defined) {
        throw new CourseNotDefinedException();
    }

    // Check idempotency
    if ($newCapacity === $this->capacity) {
        return;
    }

    // Record the decision
    $this->record(new CourseCapacityChangedEvent(
        courseId: $this->courseId,
        old: $this->capacity,
        new: $newCapacity
    ));
}
```

Decision methods express business logic clearly. They throw domain exceptions when rules are violated and record events
when decisions are valid.

## Recording new events

Use `$this->record()` to append new events:

```php
$this->record(new StudentRegisteredEvent(
    studentId: $studentId,
    name: $name
));
```

The `record()` method:

1. Asks the metadata provider for the metadata of the new event (empty metadata when no provider is configured)
2. Calls the corresponding apply method with the event and its metadata, updating the model's state immediately
3. Adds the event to the model's changes

This means recorded events are:

1. Applied immediately to the model via apply methods, with the same metadata they will be stored with
2. Returned by `getChanges()` for persistence
3. Not yet persisted until `EventStore::storeChanges()` is called

Note that you use `$this->record()` rather than returning events because `AbstractModel` manages the model's changes.
This design allows models to record multiple events for complex operations while maintaining clean method signatures.

## Respecting the consistency boundary

Every event a model records must match the query it was loaded with. Otherwise, `storeChanges()` throws an
`EventNotCoveredException` and writes nothing: two concurrent decisions could both succeed without seeing each other.

```php
$model = $eventStore->loadModel(CourseCapacityModel::class, CourseCapacityModel::buildQuery($courseId));
$model->change(30); // records a CourseCapacityChangedEvent for this course: covered by the query

$eventStore->storeChanges($model);
```

If a model must record an event that its decision does not depend on, widen the query so that it covers the event.
A model loaded with `new NoEvents()` is not checked: it depends on no past event.

Storing a model that was not loaded by the `EventStore`, or storing the same instance twice, throws a
`ModelNotLoadedException`.

## Loading only the latest events

`loadModel($class, $query, onlyLatest: N)` replays only the N most recent events of the selection, in chronological
order. This is useful when a decision only depends on the latest state, for example the current status of a request:
`onlyLatest: 1` reads a single event, whatever the length of the history.

```php
$status = $eventStore->loadModel(RequestStatusModel::class, $query, onlyLatest: 1);
```

Concurrency protection does not change: `storeChanges()` fails if an event of the whole selection was stored since
the model was loaded, even if it would not have been one of the N events read.

Three limits are worth knowing:

- **The model does not see the beginning of the history.** It may never receive the creation event, nor the events
  that initialize its properties. Write its apply methods so that they work from any event of the selection, and give
  an initial value to every property they read. The event store cannot check this: whoever chooses `onlyLatest` must
  make sure of it.
- **N counts the events of the whole selection, not of each item.** With a selection on a student OR a course,
  `onlyLatest: 1` gives the latest event of both together, which may concern the student only. If the decision needs
  the latest state of each, load one model per item, or load everything.
- **With `NoEvents`, `onlyLatest` has no effect**: no event is read, whatever its value.

`onlyLatest` accepts an integer greater than or equal to 1; a lower value throws an `InvalidArgumentException`.

## Best practices

**Keep models focused.** Each model should enforce a specific set of business rules. Don't create god models that try to
enforce everything.

**Use domain exceptions.** When business rules are violated, throw descriptive exceptions that explain what went wrong.

**Check idempotency.** Before recording events, verify the operation isn't redundant.

**Apply methods are pure state transitions.** Never perform validation or business logic in apply methods; they only
update state.

**Decision methods contain business logic.** All validation, rule enforcement, and conditional logic belongs in public
decision methods.

**Record events, don't return them.** Use `$this->record()` to append events; don't return events from decision methods.

**Models are stateful during their lifetime.** A model instance retains its state throughout the request. Load it once,
make decisions, then store changes.

**One model instance per decision.** Don't reuse a model instance for multiple unrelated decisions. Load a fresh model
for each command.

**Test decisions in isolation.** A model's decisions can be unit tested without any infrastructure (see
[Testing Models](/docs/testing/testing-models/)).

---
