---
title: "Extending with Middleware"
weight: 1
---

Middleware provides a powerful way to add cross-cutting concerns to Backslash components. It follows an onion layer
model, allowing logic to be executed before and after core operations.

## Understanding middleware

Middleware wraps component operations in layers. Each middleware can:

- Execute logic before delegating to the next layer
- Execute logic after the next layer completes
- Transform inputs or outputs
- Handle errors or side effects

The onion layer model ensures symmetric execution:

```
Outer Layer → Middle Layer → Inner Layer → [Core] → Inner Layer → Middle Layer → Outer Layer
```

Multiple Backslash core components support middleware extension:

- **CommandDispatcher**
- **EventBus**
- **EventNameMapper**
- **EventStore**
- **ProjectionStore**
- **Serializer** (dependency of ProjectionStore and EventStore for serializing projections and events to text)

## CommandDispatcher middleware

CommandDispatcher middleware wraps command dispatch. Common use cases include logging commands or handling errors:

```php
use Backslash\CommandDispatcher\CommandDispatcherInterface;
use Backslash\CommandDispatcher\MiddlewareInterface;

class LoggingCommandDispatcherMiddleware implements MiddlewareInterface
{
    public function __construct(
        private LoggerInterface $logger,
    ) {
    }

    public function dispatch(object $command, CommandDispatcherInterface $next): void
    {
        $this->logger->info('Dispatching command', [
            'command' => $command::class,
        ]);

        try {
            $next->dispatch($command);
            $this->logger->info('Command completed successfully');
        } catch (Throwable $e) {
            $this->logger->error('Command failed', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
```

Register it with the dispatcher:

```php
$dispatcher->addMiddleware(new LoggingCommandDispatcherMiddleware($logger));
```

## EventStore middleware

EventStore middleware wraps every public method of the `EventStore`: loading a model, storing its changes, fetching
committed events and inspecting them. Common use cases include transactions, logging, or scoping every selection to a
tenant.

The following example adds tenant filtering to every selection, avoiding the need to repeat this condition in every
query throughout the application:

```php
use Backslash\Event\SequencedEvents;
use Backslash\EventStore\EventStoreInterface;
use Backslash\EventStore\InspectorInterface;
use Backslash\EventStore\MiddlewareInterface;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\EventClass;
use Backslash\EventStore\Query\Identifier;
use Backslash\EventStore\Query\Metadata;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\EventStore\Query\QueryItem;
use Backslash\EventStore\ReadOptions;
use Backslash\EventStore\SequencePosition;
use Backslash\Model\ModelInterface;

final class TenantScopingEventStoreMiddleware implements MiddlewareInterface
{
    private string $tenantId;

    public function __construct(string $tenantId)
    {
        $this->tenantId = $tenantId;
    }

    public function loadModel(
        string $modelClass,
        NoEvents|AllEvents|Query $selection,
        ?int $onlyLatest,
        EventStoreInterface $next,
    ): ModelInterface {
        return $next->loadModel($modelClass, $this->scope($selection), $onlyLatest);
    }

    public function storeChanges(ModelInterface $model, EventStoreInterface $next): void
    {
        $next->storeChanges($model);
    }

    public function fetch(
        NoEvents|AllEvents|Query $selection,
        ?ReadOptions $options,
        EventStoreInterface $next,
    ): SequencedEvents {
        return $next->fetch($this->scope($selection), $options);
    }

    public function inspect(
        InspectorInterface $inspector,
        SequencePosition $after,
        int $pageSize,
        EventStoreInterface $next,
    ): void {
        $next->inspect($inspector, $after, $pageSize);
    }

    private function scope(NoEvents|AllEvents|Query $selection): NoEvents|AllEvents|Query
    {
        $tenant = Metadata::is('tenant_id', $this->tenantId);
        if ($selection instanceof NoEvents) {
            return $selection;
        }
        if ($selection instanceof AllEvents) {
            return new Query($tenant);
        }

        // Add the tenant filter to every item, preserving the OR between items
        $scoped = null;
        foreach ($selection->items as $item) {
            $filters = [...$this->filtersOf($item), $tenant];
            $scoped = $scoped === null ? new Query(...$filters) : $scoped->or(...$filters);
        }
        return $scoped;
    }

    /** @return list<EventClass|Identifier|Metadata> */
    private function filtersOf(QueryItem $item): array
    {
        $filters = $item->eventClasses === [] ? [] : [EventClass::in(...$item->eventClasses)];
        return [...$filters, ...$item->identifiers, ...$item->metadata];
    }
}
```

Because the selection a model is loaded with also protects its changes, the events it records must carry the tenant
too: give them this metadata with a metadata provider (see
[Providing Metadata](/docs/customization/providing-metadata/)).

Register it with the EventStore:

```php
$eventStore->addMiddleware(new TenantScopingEventStoreMiddleware($tenantId));
```

## EventBus middleware

EventBus middleware wraps event publishing. Common use cases include logging or measuring the published events:

```php
use Backslash\Event\PendingEvents;
use Backslash\EventBus\EventPublisherInterface;
use Backslash\EventBus\MiddlewareInterface;

final class LoggingEventBusMiddleware implements MiddlewareInterface
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function publish(PendingEvents $events, EventPublisherInterface $next): void
    {
        foreach ($events as $event) {
            $this->logger->debug('Publishing event', ['event' => $event->event::class]);
        }
        $next->publish($events);
    }
}
```

Register it with the EventBus:

```php
$eventBus->addMiddleware(new LoggingEventBusMiddleware($logger));
```

## ProjectionStore middleware

ProjectionStore middleware wraps access to the storage adapter.

```php
use Backslash\ProjectionStore\MiddlewareInterface;
use Backslash\ProjectionStore\ProjectionStoreInterface;
use Backslash\Projection\ProjectionInterface;

class LoggingProjectionStoreMiddleware implements MiddlewareInterface
{
    public function __construct(
        private LoggerInterface $logger,
    ) {
    }

    public function find(string $id, string $class, ProjectionStoreInterface $next): ProjectionInterface
    {
        $this->logger->debug('Loading projection', ['id' => $id, 'class' => $class]);
        return $next->find($id, $class);
    }

    public function has(string $id, string $class, ProjectionStoreInterface $next): bool
    {
        return $next->has($id, $class);
    }

    public function store(ProjectionInterface $projection, ProjectionStoreInterface $next): void
    {
        $this->logger->debug('Storing projection', ['class' => $projection::class]);
        $next->store($projection);
    }

    // Implement other required methods...
}
```

## Built-in middleware

Backslash provides several ready-to-use middleware:

**CacheProjectionStoreMiddleware** - Caches loaded projections in memory to avoid unnecessary storage communication,
significantly improving performance when projections are accessed multiple times:

```php
use Backslash\CacheProjectionStoreMiddleware\CacheProjectionStoreMiddleware;

$projectionStore->addMiddleware(new CacheProjectionStoreMiddleware());
```

**SqliteTransactionEventStoreMiddleware** - Wraps `EventStore::storeChanges()` in a SQLite transaction started with
`BEGIN IMMEDIATE`: begins before the append, commits after the event handlers succeed, rolls back if anything fails.
Nested calls, such as a handler that stores another model, run in the same transaction:

```php
use Backslash\SqliteTransactionEventStoreMiddleware\SqliteTransactionEventStoreMiddleware;

$eventStore->addMiddleware(new SqliteTransactionEventStoreMiddleware($pdo));
```

## Middleware execution order

Middleware executes in reverse order of registration (LIFO - Last In, First Out). The last middleware added executes
first:

```php
$dispatcher->addMiddleware($logging);      // Executes third (innermost)
$dispatcher->addMiddleware($validation);   // Executes second
$dispatcher->addMiddleware($transaction);  // Executes first (outermost)
```

When a command is dispatched:

1. Transaction middleware starts transaction
2. Validation middleware validates command
3. Logging middleware logs the command
4. Command handler executes
5. Logging middleware logs completion
6. Validation middleware completes
7. Transaction middleware commits

This onion-layer pattern ensures middleware executes symmetrically before and after the core operation.

Here's a concrete example combining a custom middleware with a built-in one:

```php
use Backslash\SqliteTransactionEventStoreMiddleware\SqliteTransactionEventStoreMiddleware;

// Order matters: the SQLite transaction must wrap the audit log write below,
// so a failed handler rolls back both the events and the audit log entry.
$eventStore->addMiddleware(new AuditLogEventStoreMiddleware($pdo));          // Inner
$eventStore->addMiddleware(new SqliteTransactionEventStoreMiddleware($pdo)); // Outer
```

Execution flow:

1. SQLite transaction begins
2. `storeChanges()` executes: events are appended and published
3. `AuditLogEventStoreMiddleware` writes an audit log entry, using the same SQLite connection
4. SQLite transaction commits, or rolls back everything together if any step failed

## Inner middleware

By default, `addMiddleware()` adds a new outer layer to the onion. If you need a middleware to execute closest to the
core (innermost layer), use `addInnerMiddleware()` instead:

```php
$dispatcher->addMiddleware($transaction);          // Outer layer
$dispatcher->addMiddleware($logging);              // Middle layer
$dispatcher->addInnerMiddleware($tracing);         // Inner layer (closest to core)
```

Execution flow:

```
Transaction → Logging → Tracing → [Core] → Tracing → Logging → Transaction
```

This is useful when a middleware must always run closest to the core, regardless of what other middleware has already
been registered. For example, the use case testing helpers use `addInnerMiddleware()` to ensure their tracing middleware
captures exactly what the core produces, even when the host application has added its own middleware to the EventBus or
ProjectionStore.

All components that support middleware provide both `addMiddleware()` and `addInnerMiddleware()`.

## Best practices

**Keep middleware focused.** Each middleware should handle a single concern; avoid creating god middleware that handles
multiple responsibilities.

**Make middleware reusable.** Write middleware that works with any component of its type, not just specific use cases.

**Consider execution order.** Add middleware in the correct order based on dependencies; transactions should wrap
validation, validation should wrap logging, etc.

**Handle exceptions appropriately.** Middleware can catch and transform exceptions, but be careful not to swallow
important errors that should propagate to callers.

**Test middleware independently.** Middleware should be testable in isolation from the components they wrap.

**Document side effects.** If middleware modifies state or has side effects, document this clearly in comments or
documentation.

**Use built-in middleware when available.** Backslash provides common middleware implementations; use them instead of
rolling your own.

---
