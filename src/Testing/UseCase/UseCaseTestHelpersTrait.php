<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase;

use Backslash\CommandDispatcher\CommandDispatcherInterface;
use Backslash\EventBus\EventBus;
use Backslash\EventStore\EventStoreInterface;
use Backslash\ProjectionStore\InMemoryProjectionStoreAdapter;
use Backslash\ProjectionStore\ProjectionStore;
use Backslash\Testing\UseCase\Constraint\UpdatedProjectionsMustContain;
use Backslash\Testing\UseCase\Constraint\UpdatedProjectionsMustContainExactly;
use Backslash\Testing\UseCase\Constraint\UpdatedProjectionsMustContainOnly;
use Backslash\Testing\UseCase\Constraint\UpdatedProjectionsMustCount;
use Backslash\Testing\UseCase\Constraint\PublishedEventsMustContain;
use Backslash\Testing\UseCase\Constraint\PublishedEventsMustContainExactly;
use Backslash\Testing\UseCase\Constraint\PublishedEventsMustContainOnly;
use Backslash\Testing\UseCase\Constraint\PublishedEventsMustCount;

/**
 * Use case tests: the application started (event store, event bus, command and event handlers), the history given
 * by events and commands, then assertions on the published events and the updated projections.
 */
trait UseCaseTestHelpersTrait
{
    private ?UseCaseEnvironment $useCaseEnvironment = null;

    /**
     * Asserts that at least one event of the class was published.
     */
    public static function assertPublishedEventsContain(string $eventFqcn, PublishedEvents $publishedEvents): void
    {
        self::assertThat($publishedEvents, new PublishedEventsMustContain($eventFqcn));
    }

    /**
     * Asserts that every published event is of the class.
     */
    public static function assertPublishedEventsContainOnly(string $eventFqcn, PublishedEvents $publishedEvents): void
    {
        self::assertThat($publishedEvents, new PublishedEventsMustContainOnly($eventFqcn));
    }

    /**
     * Asserts how many events of each class were published. Classes that are not listed are not checked.
     *
     * @param array<class-string, int> $eventFqcnAndCount
     */
    public static function assertPublishedEventsContainExactly(
        array $eventFqcnAndCount,
        PublishedEvents $publishedEvents,
    ): void {
        foreach ($eventFqcnAndCount as $fqcn => $count) {
            self::assertThat($publishedEvents, new PublishedEventsMustContainExactly($count, $fqcn));
        }
    }

    /**
     * Asserts that no event of the class was published.
     */
    public static function assertPublishedEventsDoNotContain(
        string $eventClass,
        PublishedEvents $publishedEvents,
    ): void {
        self::assertPublishedEventsContainExactly([$eventClass => 0], $publishedEvents);
    }

    /**
     * Asserts how many events were published, whatever their class.
     */
    public static function assertPublishedEventsCount(int $count, PublishedEvents $publishedEvents): void
    {
        self::assertThat($publishedEvents, new PublishedEventsMustCount($count));
    }

    /**
     * Asserts that at least one projection of the class was updated.
     */
    public static function assertUpdatedProjectionsContain(
        string $projectionFqcn,
        UpdatedProjections $updatedProjections,
    ): void {
        self::assertThat($updatedProjections, new UpdatedProjectionsMustContain($projectionFqcn));
    }

    /**
     * Asserts that every updated projection is of the class.
     */
    public static function assertUpdatedProjectionsContainOnly(
        string $projectionFqcn,
        UpdatedProjections $updatedProjections,
    ): void {
        self::assertThat($updatedProjections, new UpdatedProjectionsMustContainOnly($projectionFqcn));
    }

    /**
     * Asserts how many projections of each class were updated. Classes that are not listed are not checked.
     *
     * @param array<class-string, int> $projectionFqcnAndCount
     */
    public static function assertUpdatedProjectionsContainExactly(
        array $projectionFqcnAndCount,
        UpdatedProjections $updatedProjections,
    ): void {
        foreach ($projectionFqcnAndCount as $fqcn => $count) {
            self::assertThat($updatedProjections, new UpdatedProjectionsMustContainExactly($count, $fqcn));
        }
    }

    /**
     * Asserts that no projection of the class was updated.
     */
    public static function assertUpdatedProjectionsDoNotContain(
        string $projectionFqcn,
        UpdatedProjections $updatedProjections,
    ): void {
        self::assertUpdatedProjectionsContainExactly([$projectionFqcn => 0], $updatedProjections);
    }

    /**
     * Asserts how many projections were updated, whatever their class.
     */
    public static function assertUpdatedProjectionsCount(int $count, UpdatedProjections $updatedProjections): void
    {
        self::assertThat($updatedProjections, new UpdatedProjectionsMustCount($count));
    }

    /**
     * Receives the application's services, with their middlewares, and adds the tracing middlewares. Without a
     * projection store, an in-memory one is used.
     */
    protected function setUpUseCases(
        EventBus $eventBus,
        CommandDispatcherInterface $dispatcher,
        EventStoreInterface $eventStore,
        ?ProjectionStore $projectionStore = null,
    ): void {
        $eventBusMiddleware = new UseCaseEventBusMiddleware();
        $eventBus->addInnerMiddleware($eventBusMiddleware);
        $projectionStoreMiddleware = new UseCaseProjectionStoreMiddleware();
        $projectionStore ??= new ProjectionStore(new InMemoryProjectionStoreAdapter());
        $projectionStore->addInnerMiddleware($projectionStoreMiddleware);
        $this->useCaseEnvironment = new UseCaseEnvironment(
            $dispatcher,
            $eventStore,
            $eventBusMiddleware,
            $projectionStoreMiddleware,
        );
    }

    /**
     * Runs the use cases in order, on the same application: each one sees what the previous ones wrote.
     */
    protected function runUseCases(UseCase ...$useCases): void
    {
        if ($this->useCaseEnvironment === null) {
            throw UseCasesNotSetUpException::create();
        }
        foreach ($useCases as $useCase) {
            $useCase->run($this->useCaseEnvironment);
        }
    }
}
