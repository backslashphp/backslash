---
title: "Testing Use Cases"
weight: 3
---

A use case test runs a use case in the most realistic context: the application is started (event store, event bus,
command handlers, event handlers), the history is built by commands, then assertions are made on the published events
and the updated projections. A use case can be a command, a sequence of commands, an application service, a projection
rebuild, or a consumer.

## Understanding use cases

`UseCaseTestHelpersTrait` receives the application's services once, in the `setUp()` of your base test case (see
[Setting Up Tests](/docs/testing/setting-up-tests/)). Each test describes one or more `UseCase` and runs them with
`runUseCases()`.

A `UseCase` defines:

- **Initial state (Given)** via `given()` - accepts events and commands
- **Actions (When)** via `when()` - accepts commands and closures
- **Assertions (Then)** via `then()` - automatic parameter routing based on type hints
- **Expected exceptions** via `thenExpectException()` or `thenExpectExceptionMessage()`

Here's a basic example:

```php
use Backslash\Testing\UseCase\PublishedEvents;
use Backslash\Testing\UseCase\UseCase;
use PHPUnit\Framework\Attributes\Test;

final class RegisterStudentTest extends UseCaseTestCase
{
    #[Test]
    public function it_publishes_event_when_registering_student(): void
    {
        $this->runUseCases(
            new UseCase()
                ->when(new RegisterStudentCommand('1', 'John'))
                ->then(fn (PublishedEvents $events) =>
                    $this->assertPublishedEventsContainExactly([
                        StudentRegisteredEvent::class => 1,
                    ], $events)
                )
        );
    }
}
```

A `UseCase` only describes the test, without any dependency: it can be built in a helper method or a data provider.
It is immutable: each method returns a new `UseCase`.

## Setting up initial state with given()

Use `given()` to establish the initial state before executing your test action. Its items run in order.

### Given with commands

Commands passed to `given()` are dispatched before the main test action, as in production:

```php
$this->runUseCases(
    new UseCase()
        ->given(
            new DefineCourseCommand('123', 'PHP Basics', 10),
            new RegisterStudentCommand('1', 'Alice'),
        )
        ->when(new SubscribeStudentToCourseCommand('1', '123'))
        ->then(fn (PublishedEvents $events) =>
            $this->assertPublishedEventsContain(StudentSubscribedToCourseEvent::class, $events)
        )
);
```

Building the history with commands follows the use cases of the application, without having to write the events one by
one in the order the models require. Prefer it whenever a command produces the state you need.

### Given with events

`given()` also accepts events, for a state that no command produces, or a history from another context, such as
another tenant:

```php
$this->runUseCases(
    new UseCase()
        ->given(
            new CourseDefinedEvent('123', 'PHP Basics', 10),
            new NewEvent(new CourseDefinedEvent('456', 'Python', 20), new Metadata()->with('tenant_id', 'B')),
        )
        ->when(new ChangeCourseCapacityCommand('123', 20))
        ->then(fn (PublishedEvents $events) =>
            $this->assertPublishedEventsContain(CourseCapacityChangedEvent::class, $events)
        )
);
```

Given events describe a history: facts already stored, with the metadata they had when they were written. They are
stored as they are, without the metadata provider:

- **An event alone** is stored with empty metadata.
- **A `NewEvent`** is stored with its own metadata.
- **A command** goes through a model and `record()`, and so through the metadata provider, as in production.

Consecutive events are written through the event store (with `storeChanges()`), so they follow the production path:
they are published to the event handlers, stored at the time of the event store's clock, and seen by the event store's
middlewares. A middleware that scopes every selection to a tenant, for example, refuses a given event of another tenant
as it would in production.

### Given with closures

A closure without parameters is called in its place, and returns an event, a `NewEvent` or a command. Use it for a
value computed from what the previous items wrote:

```php
->given(
    new RegisterStudentCommand('1', 'Alice'),
    fn () => new SubscribeStudentToCourseCommand('1', $this->findCourseId('PHP Basics')),
)
```

## Executing actions with when()

The `when()` method defines what action you're testing. It accepts commands and closures.

### When with commands

Pass commands to `when()` to execute them through the normal command handling flow:

```php
$this->runUseCases(
    new UseCase()
        ->when(
            new RegisterStudentCommand('1', 'John'),
            new RegisterStudentCommand('2', 'Alice'),
        )
        ->then(fn (PublishedEvents $events) =>
            $this->assertPublishedEventsCount(2, $events)
        )
);
```

### When with closures

A closure whose first parameter is an `EventStoreInterface` receives the application's event store. Use it for a use
case that does not go through the dispatcher, such as an application service, a projection rebuild with `inspect()`,
or a consumer that reads with `fetch()`:

```php
$this->runUseCases(
    new UseCase()
        ->given(new RegisterStudentCommand('1', 'John'))
        ->when(function (EventStoreInterface $eventStore): void {
            new StudentNameService($eventStore)->rename('1', 'Jane');
        })
        ->then(fn (PublishedEvents $events) =>
            $this->assertNotEmpty($events->getAllOf(StudentNameChangedEvent::class))
        )
);
```

A closure without parameters is called, and if it returns a command, the command is dispatched. Multiple `when()`
calls execute in the order they're defined.

## Writing assertions with then()

The `then()` method is where you verify the results of your test. The closure receives a value according to the type
of its first parameter: `PublishedEvents`, `UpdatedProjections`, `EventStoreInterface`, or nothing.

### Asserting on published events

Use `then()` with a `PublishedEvents` parameter to verify which events were published:

```php
$this->runUseCases(
    new UseCase()
        ->when(new RegisterStudentCommand('1', 'John'))
        ->then(function (PublishedEvents $events): void {
            $this->assertPublishedEventsContain(StudentRegisteredEvent::class, $events);
            $this->assertPublishedEventsCount(1, $events);

            /** @var StudentRegisteredEvent $event */
            $event = $events->getAllOf(StudentRegisteredEvent::class)[0]->event;
            $this->assertSame('John', $event->name);
        })
);
```

`PublishedEvents` contains the events published **during the when() phase only**, as `PendingEvent` envelopes with
their metadata and time. Events from the given() phase are published to the event handlers, but are not included in
this collection.

### Asserting on updated projections

Use `then()` with an `UpdatedProjections` parameter to verify which projections were updated:

```php
$this->runUseCases(
    new UseCase()
        ->given(
            new DefineCourseCommand('123', 'PHP Basics', 10),
            new RegisterStudentCommand('1', 'John'),
        )
        ->when(new SubscribeStudentToCourseCommand('1', '123'))
        ->then(fn (UpdatedProjections $projections) =>
            $this->assertUpdatedProjectionsContain(StudentListProjection::class, $projections)
        )
        ->then(function (UpdatedProjections $projections): void {
            $studentList = $projections->getAllOf(StudentListProjection::class)[0];
            $this->assertStringContainsString('John (PHP Basics)', (string) $studentList);
        })
);
```

`UpdatedProjections` contains projections modified **during the when() phase only**. Use `getAllOf()` to retrieve all
updated projections of a specific type. This returns an array because several instances of the same class can be
updated by a single use case.

### Asserting on the event store

Use `then()` with an `EventStoreInterface` parameter to read the event store, for example to check the metadata of the
stored events, or to load a model:

```php
$this->runUseCases(
    new UseCase()
        ->when(new RegisterStudentCommand('1', 'John'))
        ->then(function (EventStoreInterface $eventStore): void {
            $events = $eventStore->fetch(new Query(Identifier::is('studentId', '1')));
            $this->assertSame('tenant-A', $events->first()->metadata->get('tenant_id'));
        })
);
```

### Custom assertions without parameters

Use `then()` with no parameters for arbitrary assertion logic:

```php
$this->runUseCases(
    new UseCase()
        ->when(new RegisterStudentCommand('1', 'John'))
        ->then(function (): void {
            $projection = $this->container->get(ProjectionStoreInterface::class)
                ->find(StudentListProjection::ID, StudentListProjection::class);
            $this->assertStringContainsString('John', (string) $projection);
        })
);
```

All `then()` callbacks execute after the when() phase completes, and you can chain multiple `then()` calls with
different parameter types.

## Testing business rule violations

Test that commands throw exceptions using `thenExpectException()`:

```php
#[Test]
public function it_prevents_subscription_to_full_course(): void
{
    $this->runUseCases(
        new UseCase()
            ->given(
                new DefineCourseCommand('123', 'PHP Basics', 1),
                new RegisterStudentCommand('1', 'John'),
                new RegisterStudentCommand('2', 'Alice'),
                new SubscribeStudentToCourseCommand('1', '123'),
            )
            ->when(new SubscribeStudentToCourseCommand('2', '123'))
            ->thenExpectException(CourseAtFullCapacityException::class)
    );
}
```

The test passes only if the expected exception is thrown during the when() phase; otherwise, it fails. Test for
specific exception messages using `thenExpectExceptionMessage()`:

```php
->when(new SubscribeStudentToCourseCommand('2', '123'))
->thenExpectExceptionMessage('Course is at full capacity')
```

An exception that is not expected is not caught: the test fails with it.

## Running several use cases

`runUseCases()` accepts several use cases, executed in order on the same application. Each one sees the effects of
the previous ones, and its assertions only see its own when() phase:

```php
#[Test]
public function it_handles_complete_subscription_lifecycle(): void
{
    $subscribe = new UseCase()
        ->given(
            new DefineCourseCommand('123', 'PHP Basics', 10),
            new RegisterStudentCommand('1', 'John'),
        )
        ->when(new SubscribeStudentToCourseCommand('1', '123'))
        ->then(fn (PublishedEvents $events) =>
            $this->assertPublishedEventsContain(StudentSubscribedToCourseEvent::class, $events)
        );

    $unsubscribe = new UseCase()
        ->when(new UnsubscribeStudentFromCourseCommand('1', '123'))
        ->then(fn (PublishedEvents $events) =>
            $this->assertPublishedEventsContain(StudentUnsubscribedFromCourseEvent::class, $events)
        );

    $oops = new UseCase()
        ->when(new UnsubscribeStudentFromCourseCommand('1', '123'))
        ->thenExpectException(StudentNotSubscribedToCourseException::class);

    $this->runUseCases($subscribe, $unsubscribe, $oops);
}
```

Use cases can also start from a common base, since each method returns a new `UseCase`:

```php
$base = new UseCase()->given(new DefineCourseCommand('123', 'PHP Basics', 10));

$this->runUseCases(
    $base->when(new ChangeCourseCapacityCommand('123', 20))->then(/* ... */),
);
```

## Forgetting to run a use case

A `UseCase` that is built but never passed to `runUseCases()` throws a `UseCaseNotRunException` when it is destroyed,
at the end of the test method at the latest: its assertions would otherwise never be checked, and the test would pass
silently.

```php
$useCase = new UseCase()->when(/* ... */)->then(/* ... */);
// runUseCases() forgotten: the test fails with a UseCaseNotRunException
```

Only the last `UseCase` of a chain is checked: a `UseCase` from which another one was derived, such as `$base` above,
does not need to be run. Calling `runUseCases()` before `setUpUseCases()` throws a `UseCasesNotSetUpException`.

## Using the assertions

`UseCaseTestHelpersTrait` provides assertions for published events and updated projections:

**Event assertions:**

```php
// Assert an event was published
$this->assertPublishedEventsContain(CourseDefinedEvent::class, $events);

// Assert only a specific event type was published
$this->assertPublishedEventsContainOnly(CourseDefinedEvent::class, $events);

// Assert exact count of specific events
$this->assertPublishedEventsContainExactly([
    CourseDefinedEvent::class => 1,
    CourseCapacityChangedEvent::class => 2,
], $events);

// Assert total event count
$this->assertPublishedEventsCount(3, $events);

// Assert an event was NOT published
$this->assertPublishedEventsDoNotContain(CourseDeletedEvent::class, $events);
```

**Projection assertions:**

```php
// Assert a projection was updated
$this->assertUpdatedProjectionsContain(CourseProjection::class, $projections);

// Assert only a specific projection type was updated
$this->assertUpdatedProjectionsContainOnly(CourseProjection::class, $projections);

// Assert exact count of updated projections
$this->assertUpdatedProjectionsContainExactly([
    CourseProjection::class => 1,
    StudentProjection::class => 2,
], $projections);

// Assert a projection type was NOT updated
$this->assertUpdatedProjectionsDoNotContain(CourseProjection::class, $projections);

// Assert total projection update count
$this->assertUpdatedProjectionsCount(3, $projections);
```

## Best practices

**Use the Given-When-Then pattern.** Structure your tests with `given()` for setup, `when()` for actions, and `then()`
for assertions. This makes tests readable and self-documenting.

**Build the history with commands.** Commands in `given()` follow the use cases of the application; keep events for
states that no command produces.

**Keep use cases focused.** Each test should verify one behavior; avoid testing multiple unrelated behaviors in a single
use case. Name tests with `it_` prefix describing the expected behavior (e.g.,
`it_publishes_event_when_registering_student`).

**Test both success and failure.** Write use cases for both successful operations and business rule violations using
`thenExpectException()`.

**Leave the rules of a model to model tests.** Use case tests check how the pieces work together; test each rule of a
model in a model test (see [Testing Models](/docs/testing/testing-models/)).

**Run several use cases for workflows.** When testing multi-step processes, create a use case for each step and run
them together with `runUseCases($first, $second)`.

**Use #[Test] attribute.** Prefer the `#[Test]` attribute over the `test_` prefix or `@test` docblock annotation for
marking test methods.

**Type-hint then() parameters.** Always type-hint the parameter in `then()` callbacks to enable automatic routing:
`then(fn (PublishedEvents $events) => ...)` instead of `then(fn ($events) => ...)`.

---
