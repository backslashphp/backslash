---
title: "Defining Services"
weight: 1
---

Using a dependency injection container is beneficial for bootstrapping Backslash applications. The number of components
and their dependencies makes a container practical for managing instantiation and wiring.

The demo application implements its own PSR-11 container in `src/Infrastructure/Container.php` for demonstration
purposes. In production applications, prefer using your framework's built-in container (Laravel, Symfony, Slim, etc.) or
a dedicated container library like `php-di/php-di` or `league/container`. These mature containers provide features like
auto-wiring, configuration caching, and better performance.

This section shows how to define Backslash components as services in your dependency injection container.

## Understanding Backslash interfaces

Backslash provides an interface for each component. These interfaces serve as contracts that define what operations each
component supports, independent of their concrete implementations.

The core interfaces include:

- `CommandDispatcherInterface` for command dispatching
- `EventBusInterface` for event publishing and subscription
- `EventStoreInterface` for loading models, storing their changes and reading committed events
- `ProjectionStoreInterface` for projection storage and querying
- `EventNameMapperInterface` for the names events are stored under
- `MetadataProviderInterface` for the metadata of new events
- `SerializerInterface` for object serialization

Services depend on interfaces rather than concrete implementations, making code more flexible and testable:

```php
class CourseCommandHandler
{
    public function __construct(
        private EventStoreInterface $eventStore,  // Depends on interface
    ) {
    }
}
```

This approach allows you to swap implementations without changing dependent code. For testing, you can inject mock
implementations; for production, you inject the real implementations configured in your container.

## Service definition patterns

Most containers support defining services through configuration files, PHP arrays, or using auto-wiring. The examples
below use closure-based definitions compatible with most PSR-11 containers:

```php
// Simple service with no dependencies
MetadataProviderInterface::class => fn () => new EmptyMetadataProvider(),

// Service with container-resolved dependencies
EventStoreInterface::class => fn (ContainerInterface $c) => new EventStore(
    $c->get(SqliteEventStoreAdapter::class),
    $c->get(EventBusInterface::class),
),

// Service with configuration
Sqlite::class => fn () => new Sqlite(getenv('DB_DSN') ?: 'sqlite:data/demo.sqlite'),
```

Adapt these patterns to your container's preferred configuration format. All Backslash components should be registered
as singleton services; instances should be shared and reused throughout your application.

## Configuring the SQLite connection

Define the database connection as a service:

```php
use Pdo\Sqlite;

Sqlite::class => function () {
    $dsn = getenv('DB_DSN') ?: 'sqlite:data/demo.sqlite';
    $pdo = new Sqlite($dsn);
    $pdo->exec('PRAGMA busy_timeout = 5000');

    return $pdo;
},
```

The event store and the projection store share this connection, so that events and projections are written in the
same transaction. Use environment variables for database configuration to support different environments.

## Configuring the EventStore

Define the EventStore with its adapter and middleware:

```php
use Backslash\EventNameMapper\EventNameMapper;
use Backslash\EventNameMapper\FqcnMappingAdapter;
use Backslash\EventStore\EventStore;
use Backslash\EventStore\EventStoreInterface;
use Backslash\Serializer\Serializer;
use Backslash\SqliteEventStore\JsonEventSerializer;
use Backslash\SqliteEventStore\JsonMetadataSerializer;
use Backslash\SqliteEventStore\SqliteEventStoreAdapter;
use Backslash\SqliteTransactionEventStoreMiddleware\SqliteTransactionEventStoreMiddleware;

SqliteEventStoreAdapter::class => function (ContainerInterface $c) {
    $eventNameMapper = new EventNameMapper(new FqcnMappingAdapter());
    return new SqliteEventStoreAdapter(
        $c->get(Sqlite::class),
        $eventNameMapper,
        new Serializer(new JsonEventSerializer($eventNameMapper)),
        new Serializer(new JsonMetadataSerializer()),
    );
},

EventStoreInterface::class => function (ContainerInterface $c) {
    $store = new EventStore(
        $c->get(SqliteEventStoreAdapter::class),
        $c->get(EventBusInterface::class),
        metadataProvider: $c->get(MetadataProviderInterface::class),
    );

    $store->addMiddleware(new SqliteTransactionEventStoreMiddleware($c->get(Sqlite::class)));

    return $store;
},
```

The `SqliteEventStoreAdapter` requires the SQLite connection, an event name mapper, and serializers for events and
metadata. Identifiers are never read back: they are always recomputed from the event payload via
`Event::getIdentifiers()`, so there's no identifiers serializer to configure.

Registering `SqliteEventStoreAdapter::class` as its own service (rather than inlining it in the `EventStoreInterface`
factory) lets installation scripts and test bootstraps resolve it directly to call `setupDatabase()`, which creates
the event store tables (see [Setting Up Tests](/docs/testing/setting-up-tests/)).

The `EventStore` receives:

- **The adapter**, which stores the events
- **The `EventBus`**, on which the new events are published after they are appended
- **A clock** (optional), any PSR-20 `ClockInterface`, which gives the time of each stored decision; `SystemClock` by
  default
- **A metadata provider** (optional), which gives each new event its metadata; `EmptyMetadataProvider` by default (see
  [Providing Metadata](/docs/customization/providing-metadata/))

Add the `SqliteTransactionEventStoreMiddleware`. Publishing happens right after appending, in the same
`storeChanges()` call. The middleware wraps `storeChanges()` in a SQLite transaction started with `BEGIN IMMEDIATE`:
if an event handler throws, the newly appended events are rolled back too, and concurrent writers wait for the
transaction instead of failing midway.

For tests and demos, the `InMemoryEventStoreAdapter` stores events in memory, without any configuration:

```php
use Backslash\EventStore\InMemoryEventStoreAdapter;

$store = new EventStore(new InMemoryEventStoreAdapter(), $eventBus);
```

### Choosing stored event names

`FqcnMappingAdapter` stores each event under its fully qualified class name. It needs no configuration, which suits
development and demos, but renaming or moving an event class makes its stored events unreadable.

In production, use `StaticMappingAdapter` and keep the mapping in your application:

```php
use Backslash\EventNameMapper\EventNameMapper;
use Backslash\EventNameMapper\StaticMappingAdapter;

$eventNameMapper = new EventNameMapper(new StaticMappingAdapter([
    StudentRegistered::class => 'student-registered',
    StudentNameChanged::class => 'student-name-changed',
]));
```

A class can then be renamed or moved by updating its entry, without touching stored events. Each class needs its own
name: two classes mapped to the same name throw an `InvalidArgumentException` when the adapter is built. A class or
name missing from the mapping throws an `EventNameMappingException`.

Switching from one adapter to the other requires rewriting the names already stored, or starting from an empty event
store.

## Configuring the ProjectionStore

Define the ProjectionStore with its adapter and middleware:

```php
use Backslash\CacheProjectionStoreMiddleware\CacheProjectionStoreMiddleware;
use Backslash\ProjectionStore\ProjectionStore;
use Backslash\ProjectionStore\ProjectionStoreInterface;
use Backslash\Serializer\SerializeFunctionSerializer;
use Backslash\Serializer\Serializer;
use Backslash\SqliteProjectionStore\SqliteProjectionStoreAdapter;

SqliteProjectionStoreAdapter::class => fn (ContainerInterface $c) => new SqliteProjectionStoreAdapter(
    $c->get(Sqlite::class),
    new Serializer(new SerializeFunctionSerializer()),
),

ProjectionStoreInterface::class => function (ContainerInterface $c) {
    $store = new ProjectionStore($c->get(SqliteProjectionStoreAdapter::class));

    $store->addMiddleware(new CacheProjectionStoreMiddleware());

    return $store;
},
```

The `SqliteProjectionStoreAdapter` requires the SQLite connection and a serializer. Its `setupDatabase()` method
creates the projection table.

Add the `CacheProjectionStoreMiddleware` to cache projections in memory and reduce database queries.

For testing purposes, you can easily swap the adapters for in-memory implementations:

```php
use Backslash\ProjectionStore\InMemoryProjectionStoreAdapter;

ProjectionStoreInterface::class => function (ContainerInterface $c) {
    $adapter = getenv('APP_ENV') === 'testing'
        ? new InMemoryProjectionStoreAdapter()
        : $c->get(SqliteProjectionStoreAdapter::class);

    $store = new ProjectionStore($adapter);
    $store->addMiddleware(new CacheProjectionStoreMiddleware());

    return $store;
},
```

This approach allows tests to run faster without database dependencies while using the same service definition.

## Configuring the EventBus

Define the EventBus:

```php
use Backslash\EventBus\EventBus;
use Backslash\EventBus\EventBusInterface;

EventBusInterface::class => fn () => new EventBus(),
```

Add EventBus middleware for cross-cutting concerns like logging; see
[Extending with Middleware](/docs/customization/extending-with-middleware/).

Event handler registration (subscribing event handlers to events) does not happen here; it occurs during the boot
process explained in [Registering Handlers](/docs/application-setup/registering-handlers/).

## Configuring the CommandDispatcher

Define the CommandDispatcher under its class, and the interface as an alias. The boot process registers the command
handlers on the `CommandDispatcher`, which offers `registerHandler()`; the rest of the application only dispatches
commands and depends on `CommandDispatcherInterface`:

```php
use Backslash\CommandDispatcher\CommandDispatcher;
use Backslash\CommandDispatcher\CommandDispatcherInterface;

CommandDispatcher::class => fn () => new CommandDispatcher(),
CommandDispatcherInterface::class => fn (ContainerInterface $c) => $c->get(CommandDispatcher::class),
```

Add CommandDispatcher middleware for cross-cutting concerns like logging or validation; see
[Extending with Middleware](/docs/customization/extending-with-middleware/).

Command handler registration does not happen here; it occurs during the boot process explained
in [Registering Handlers](/docs/application-setup/registering-handlers/).

## Configuring the metadata provider

Define the metadata provider given to the `EventStore`:

```php
use Backslash\MetadataProvider\MetadataProviderInterface;

MetadataProviderInterface::class => fn () => new CorrelationIdMetadataProvider(new EmptyMetadataProvider()),
```

If your provider requires dependencies like authentication services or tenant management, inject them through the
constructor:

```php
MetadataProviderInterface::class => fn (ContainerInterface $c) => new AppMetadataProvider(
    $c->get(AuthenticationService::class),
    $c->get(TenantContext::class),
),
```

## Configuring handlers and projectors

Define each command handler, event handler, and projector as services:

```php
// Command Handlers
CourseCommandHandler::class => fn (ContainerInterface $c) =>
    new CourseCommandHandler(
        $c->get(EventStoreInterface::class),
    ),

StudentCommandHandler::class => fn (ContainerInterface $c) =>
    new StudentCommandHandler(
        $c->get(EventStoreInterface::class),
    ),

SubscriptionCommandHandler::class => fn (ContainerInterface $c) =>
    new SubscriptionCommandHandler(
        $c->get(EventStoreInterface::class),
    ),

// Projectors
CourseListProjector::class => fn (ContainerInterface $c) =>
    new CourseListProjector(
        $c->get(ProjectionStoreInterface::class),
    ),

StudentListProjector::class => fn (ContainerInterface $c) =>
    new StudentListProjector(
        $c->get(ProjectionStoreInterface::class),
    ),

// Processors
NotificationProcessor::class => fn (ContainerInterface $c) =>
    new NotificationProcessor(
        $c->get(MailerInterface::class),
    ),
```

Each handler definition injects its required dependencies through the constructor.

---
