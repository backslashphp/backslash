---
title: "Testing Models"
weight: 2
---

Testing a decision of a model needs neither an event store, nor an event bus, nor projections: a PHPUnit unit test is
enough. `ModelTestHelpersTrait` rebuilds the model from its past events and checks what it recorded.

## Writing a model test

Use the trait in a test case, rebuild the model, call a decision, then check its changes:

```php
use Backslash\Event\Metadata;
use Backslash\Event\NewEvent;
use Backslash\Testing\Model\ModelTestHelpersTrait;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CourseCapacityModelTest extends TestCase
{
    use ModelTestHelpersTrait;

    #[Test]
    public function it_changes_the_capacity(): void
    {
        $model = $this->rebuildModel(
            CourseCapacityModel::class,
            CourseCapacityModel::buildQuery('123'),
            new CourseDefinedEvent('123', 'PHP Basics', 10),
        );

        $model->change(20);

        $this->assertModelRecorded($model, new CourseCapacityChangedEvent('123', 10, 20));
    }
}
```

## Rebuilding the model

`rebuildModel($modelClass, $selection, ...$events)` rebuilds the model as `loadModel()` would: it creates the model,
gives it the metadata provider, then replays the events in order.

- **The selection is required**, as for `loadModel()`. Pass the real boundary of the model, for example the result of
  its `buildQuery()` method.
- **Every given event must match the selection.** Otherwise `loadModel()` would never have read it: the test is using
  a wrong history, and it fails with a message naming the event.
- **An event alone is replayed with empty metadata.** To replay an event with metadata, wrap it in a `NewEvent`:

```php
$model = $this->rebuildModel(
    CourseCapacityModel::class,
    CourseCapacityModel::buildQuery('123'),
    new NewEvent(new CourseDefinedEvent('123', 'PHP Basics', 10), new Metadata()->with('tenant_id', 'A')),
);
```

## Checking recorded events

`assertModelRecorded($model, ...$expected)` checks the events the model recorded, exactly and in order, comparing them
with `==`:

- An expected event alone is compared with the recorded event only.
- An expected `NewEvent` is compared with the recorded event and its metadata.

```php
$this->assertModelRecorded(
    $model,
    new NewEvent(new CourseCapacityChangedEvent('123', 10, 20), new Metadata()->with('tenant_id', 'A')),
);
```

`assertModelRecorded()` also checks that every recorded event matches the selection the model was rebuilt with, as
`storeChanges()` does: a model that records an event outside of its boundary fails in its unit test already.

`assertModelRecordedNothing($model)` checks that a decision recorded nothing, for example when it is idempotent:

```php
$model->change(10); // same capacity

$this->assertModelRecordedNothing($model);
```

Both assertions fail for a model that was not rebuilt with `rebuildModel()`.

## Testing business rule violations

A business rule that refuses a decision is tested with PHPUnit's `expectException()`:

```php
#[Test]
public function it_refuses_to_change_the_capacity_of_an_undefined_course(): void
{
    $model = $this->rebuildModel(CourseCapacityModel::class, CourseCapacityModel::buildQuery('123'));

    $this->expectException(CourseNotDefinedException::class);
    $model->change(20);
}
```

## Providing metadata

Models get their metadata from an empty provider by default. When a decision depends on the metadata of the events it
records, give the models a fake provider before rebuilding them, for example a class of your tests that returns fixed
metadata:

```php
$this->setModelMetadataProvider(new FixedMetadataProvider(new Metadata()->with('tenant_id', 'A')));

$model = $this->rebuildModel(CourseCapacityModel::class, CourseCapacityModel::buildQuery('123'), /* ... */);
```

A unit test never depends on the application's real provider.

## What model tests do not check

With the selection, a model test checks the boundary as the event store does: the coverage of the recorded events and
the consistency of the given history. It does not check concurrency, publishing, projections, or the services a
command handler calls. That's the role of use case tests (see [Testing Use Cases](/docs/testing/testing-use-cases/)):
model tests add to them, they don't replace them.

## Best practices

**Test every rule of a model here.** Model tests are fast and precise: cover each decision, each refusal and each
idempotent case.

**Use the real boundary.** Pass the model's own query to `rebuildModel()`, so that the test checks the boundary too.

**Give only the history the decision needs.** A few events are enough to put the model in the state under test.

**Keep model tests apart from use case tests.** Put them in their own test suite, so that they run in milliseconds
during development.

---
