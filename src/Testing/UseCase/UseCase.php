<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;
use Backslash\Event\NewEvent;
use Backslash\EventStore\EventStoreInterface;
use Backslash\EventStore\Query\NoEvents;
use Closure;
use Exception;
use PHPUnit\Framework\Assert;
use ReflectionFunction;
use ReflectionNamedType;

/**
 * Describes a use case test: the history given, what happens, then what must have happened. A use case is immutable:
 * each method returns a new one. It must be passed to runUseCases(), or its destruction throws a
 * UseCaseNotRunException.
 */
final class UseCase
{
    /** @var list<object> */
    private array $given = [];

    /** @var list<object> */
    private array $when = [];

    /** @var list<Closure> */
    private array $then = [];

    private ?string $expectedException = null;

    private ?string $expectedExceptionMessage = null;

    /** Run, or replaced by a use case derived from it: nothing left to check. */
    private bool $done = false;

    public function __destruct()
    {
        if (!$this->done) {
            throw UseCaseNotRunException::create();
        }
    }

    /**
     * The history, in order: an event is stored with empty metadata, a NewEvent with its own metadata, and a command
     * is dispatched. A closure without parameters is called in its place and returns one of them.
     */
    public function given(object ...$items): self
    {
        $clone = $this->derive();
        array_push($clone->given, ...array_values($items));
        return $clone;
    }

    /**
     * What happens: a command is dispatched. A closure receives the event store if its first parameter asks for an
     * EventStoreInterface; without parameters, it may return a command to dispatch.
     */
    public function when(object ...$items): self
    {
        $clone = $this->derive();
        array_push($clone->when, ...array_values($items));
        return $clone;
    }

    /**
     * An assertion, run after when(). The closure receives, by the type of its first parameter, the PublishedEvents,
     * the UpdatedProjections or the EventStoreInterface.
     */
    public function then(Closure $assertion): self
    {
        $clone = $this->derive();
        $clone->then[] = $assertion;
        return $clone;
    }

    /**
     * Expects the when() part to throw an exception of the class. The use case fails if none is thrown. The then()
     * assertions still run, on what was published and stored before the exception.
     *
     * @param class-string<Exception> $exceptionClass
     */
    public function thenExpectException(string $exceptionClass): self
    {
        $clone = $this->derive();
        $clone->expectedException = $exceptionClass;
        return $clone;
    }

    /**
     * Expects the when() part to throw an exception with exactly this message. An exception with another message is
     * not caught: the test fails with it.
     */
    public function thenExpectExceptionMessage(string $message): self
    {
        $clone = $this->derive();
        $clone->expectedExceptionMessage = $message;
        return $clone;
    }

    /**
     * Runs the use case: the given() items, then the when() items, then the assertions. Called by runUseCases().
     *
     * @internal
     */
    public function run(UseCaseEnvironment $environment): void
    {
        $this->done = true;

        // GIVEN: published to the handlers, but not traced.
        $environment->eventBusMiddleware->stopTracing();
        $environment->projectionStoreMiddleware->stopTracing();
        $this->runGiven($environment);

        // WHEN
        $environment->eventBusMiddleware->startTracing();
        $environment->projectionStoreMiddleware->startTracing();
        $exceptionThrown = false;
        $messageThrown = false;
        foreach ($this->when as $item) {
            try {
                $this->runWhen($item, $environment);
            } catch (Exception $e) {
                $expected = false;
                if ($this->expectedException !== null && $e instanceof $this->expectedException) {
                    $exceptionThrown = true;
                    $expected = true;
                }
                if ($this->expectedExceptionMessage !== null && $e->getMessage() === $this->expectedExceptionMessage) {
                    $messageThrown = true;
                    $expected = true;
                }
                if (!$expected) {
                    throw $e;
                }
            }
        }
        if ($this->expectedException !== null) {
            Assert::assertTrue(
                $exceptionThrown,
                sprintf('Exception %s was expected to be thrown.', $this->expectedException),
            );
        }
        if ($this->expectedExceptionMessage !== null) {
            Assert::assertTrue(
                $messageThrown,
                sprintf('An exception with message "%s" was expected to be thrown.', $this->expectedExceptionMessage),
            );
        }

        // THEN
        $publishedEvents = new PublishedEvents($environment->eventBusMiddleware->getTracedEvents());
        $environment->eventBusMiddleware->clearTrace();
        $updatedProjections = new UpdatedProjections($environment->projectionStoreMiddleware->getTracedProjections());
        $environment->projectionStoreMiddleware->clearTrace();
        foreach ($this->then as $assertion) {
            match (self::firstParameterType($assertion)) {
                PublishedEvents::class => $assertion($publishedEvents),
                UpdatedProjections::class => $assertion($updatedProjections),
                EventStoreInterface::class => $assertion($environment->eventStore),
                default => $assertion(),
            };
        }
    }

    private function derive(): self
    {
        $clone = clone $this;
        $clone->done = false;
        $this->done = true;
        return $clone;
    }

    private function runGiven(UseCaseEnvironment $environment): void
    {
        /** @var list<NewEvent> $events */
        $events = [];
        foreach ($this->given as $item) {
            if ($item instanceof Closure) {
                $item = $item();
            }
            if ($item instanceof EventInterface || $item instanceof NewEvent) {
                $events[] = $item instanceof NewEvent ? $item : new NewEvent($item, new Metadata());
                continue;
            }
            $this->storeGivenEvents($events, $environment);
            $events = [];
            $environment->dispatcher->dispatch($item);
        }
        $this->storeGivenEvents($events, $environment);
    }

    /**
     * @param list<NewEvent> $events
     */
    private function storeGivenEvents(array $events, UseCaseEnvironment $environment): void
    {
        if ($events === []) {
            return;
        }
        /** @var GivenEventsModel $model */
        $model = $environment->eventStore->loadModel(GivenEventsModel::class, new NoEvents());
        $model->add(...$events);
        $environment->eventStore->storeChanges($model);
    }

    private function runWhen(object $item, UseCaseEnvironment $environment): void
    {
        if (!$item instanceof Closure) {
            $environment->dispatcher->dispatch($item);
            return;
        }
        $type = self::firstParameterType($item);
        if ($type === EventStoreInterface::class) {
            $item($environment->eventStore);
            return;
        }
        $command = $item();
        if ($type === null && is_object($command)) {
            $environment->dispatcher->dispatch($command);
        }
    }

    /**
     * @return ?string The name of the type of the first parameter, or null without parameters
     */
    private static function firstParameterType(Closure $closure): ?string
    {
        $parameters = new ReflectionFunction($closure)->getParameters();
        if ($parameters === []) {
            return null;
        }
        $type = $parameters[0]->getType();
        return $type instanceof ReflectionNamedType ? $type->getName() : '';
    }
}
