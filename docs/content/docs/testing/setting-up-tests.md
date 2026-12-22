---
title: "Setting Up Tests"
weight: 1
---

Backslash provides PHPUnit helpers for two kinds of tests, under `Backslash\Testing`:

| Namespace                    | What is tested                                       | With                                 |
|------------------------------|------------------------------------------------------|--------------------------------------|
| `Backslash\Testing\Model`    | a decision of a model, in isolation                  | events, the model's recorded changes |
| `Backslash\Testing\UseCase`  | a use case, from the command to the projections      | the application started, commands    |

**Model tests** check the business rules of a model without any infrastructure: no event store, no event bus, no
projections. They run in milliseconds. **Use case tests** check a complete use case in the most realistic context: the
application is started, the history is built by commands, and assertions are made on the published events and the
updated projections.

The two complement each other: model tests cover every rule of a model, use case tests cover how the pieces work
together. Keep them in separate test cases, since their setups have nothing in common.

## Installing PHPUnit

Add PHPUnit to your project:

```shell
composer require --dev phpunit/phpunit
```

## Creating phpunit.xml

Create a `phpunit.xml` configuration file in your project root, with one test suite per kind of test:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit bootstrap="vendor/autoload.php">
    <testsuites>
        <testsuite name="Model">
            <directory>tests/Model</directory>
        </testsuite>
        <testsuite name="UseCase">
            <directory>tests/UseCase</directory>
        </testsuite>
    </testsuites>
    <php>
        <env name="APP_ENV" value="testing"/>
    </php>
</phpunit>
```

Run the model tests while developing, and every test in continuous integration:

```shell
vendor/bin/phpunit --testsuite Model
vendor/bin/phpunit
```

## Configuring the application for tests

Use case tests run with the application's own services, with their middlewares. Configure your container so that, when
`APP_ENV` is `testing`, the event store and the projection store use the in-memory adapters:

```php
SqliteEventStoreAdapter::class => /* ... */,

EventStoreInterface::class => function (ContainerInterface $c) {
    $adapter = getenv('APP_ENV') === 'testing'
        ? new InMemoryEventStoreAdapter()
        : $c->get(SqliteEventStoreAdapter::class);

    return new EventStore($adapter, $c->get(EventBusInterface::class), /* ... */);
},
```

In-memory adapters need no database: each test starts from an empty event store, and no test touches a file. If you
prefer to run the tests on SQLite, use an in-memory database (`sqlite::memory:`) and call `setupDatabase()` on the
adapters in the base test case.

## Creating a base test case for use cases

Create an abstract base test case that starts the application and gives its services to `UseCaseTestHelpersTrait`.
The way you obtain the services depends on how your application is structured. Here's an example using a PSR-11
container:

```php
<?php

declare(strict_types=1);

namespace Tests\UseCase;

use Backslash\CommandDispatcher\CommandDispatcherInterface;
use Backslash\EventBus\EventBusInterface;
use Backslash\EventStore\EventStoreInterface;
use Backslash\ProjectionStore\ProjectionStoreInterface;
use Backslash\Testing\UseCase\UseCaseTestHelpersTrait;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;

abstract class UseCaseTestCase extends TestCase
{
    use UseCaseTestHelpersTrait;

    protected ContainerInterface $container;

    protected function setUp(): void
    {
        parent::setUp();

        // Bootstrap your DI container
        $this->container = require __DIR__ . '/../../bootstrap.php';

        $this->setUpUseCases(
            $this->container->get(EventBusInterface::class),
            $this->container->get(CommandDispatcherInterface::class),
            $this->container->get(EventStoreInterface::class),
            $this->container->get(ProjectionStoreInterface::class),
        );

        // Set up initial test data
        $this->createInitialTestData();
    }

    private function createInitialTestData(): void
    {
        $dispatcher = $this->container->get(CommandDispatcherInterface::class);

        // Dispatch commands to generate data used by the tests
        // Example: $dispatcher->dispatch(new RegisterUserCommand('user-1', 'John', 'Smith'));
    }
}
```

This base test case provides:

- **Container bootstrap**: Loads the application's dependency injection container; build a new one for each test, so
  that every test starts from an empty event store
- **The application's services**: `setUpUseCases()` receives the `EventBus`, the `CommandDispatcher`, the `EventStore` and,
  optionally, the `ProjectionStore`; without a projection store, an in-memory one is used
- **Use case helpers**: `runUseCases()` and the assertions on published events and updated projections, covered in
  [Testing Use Cases](/docs/testing/testing-use-cases/)
- **Initial test data**: Optional `createInitialTestData()` method to set up common fixtures shared across tests; use
  this to create baseline data like system users or default configurations, avoiding duplication in individual tests

Model tests need no base test case: they extend PHPUnit's `TestCase` and use `ModelTestHelpersTrait` (see
[Testing Models](/docs/testing/testing-models/)). Create one only to share something between them, such as a fake
metadata provider.

Backslash provides traits rather than base classes, so that your base test cases can extend the one of your framework,
such as `KernelTestCase` in Symfony or `Tests\TestCase` in Laravel.

---
