<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase;

use Backslash\CommandDispatcher\CommandDispatcher;
use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;
use Backslash\Event\NewEvent;
use Backslash\Event\PendingEvent;
use Backslash\Event\SequencedEvent;
use Backslash\EventBus\EventBus;
use Backslash\EventBus\EventHandlerInterface;
use Backslash\EventStore\EventStore;
use Backslash\EventStore\EventStoreInterface;
use Backslash\EventStore\InMemoryEventStoreAdapter;
use Backslash\EventStore\Query\AllEvents;
use Backslash\MetadataProvider\MetadataProviderInterface;
use Backslash\ProjectionStore\InMemoryProjectionStoreAdapter;
use Backslash\ProjectionStore\ProjectionStore;
use Backslash\Shared\CommandDispatcher\CallableTestHandler;
use Backslash\Shared\CommandDispatcher\ConfigurableTestCommand;
use Backslash\Shared\Event\CourseCreatedEvent;
use Backslash\Shared\Event\StudentRegisteredEvent;
use Backslash\Shared\Model\StudentRegistrationModel;
use Backslash\Shared\Projection\TestFooProjection;
use DomainException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class UseCaseTest extends TestCase
{
    use UseCaseTestHelpersTrait;

    private EventStore $eventStore;

    private ProjectionStore $projectionStore;

    /** @var list<string> */
    private array $handled = [];

    protected function setUp(): void
    {
        $this->projectionStore = new ProjectionStore(new InMemoryProjectionStoreAdapter());
        $eventBus = new EventBus();
        $eventBus->subscribe(StudentRegisteredEvent::class, $this->projector());
        $this->eventStore = new EventStore(
            new InMemoryEventStoreAdapter(),
            $eventBus,
            metadataProvider: $this->tenantProvider(),
        );

        $dispatcher = new CommandDispatcher();
        $dispatcher->registerHandler(
            ConfigurableTestCommand::class,
            new CallableTestHandler(function (ConfigurableTestCommand $command): void {
                if ($command->id === 'fail') {
                    throw new DomainException('The command failed.');
                }
                $model = $this->eventStore->loadModel(
                    StudentRegistrationModel::class,
                    StudentRegistrationModel::getQuery($command->id),
                );
                $model->register($command->id, 'Student ' . $command->id);
                $this->eventStore->storeChanges($model);
            }),
        );

        $this->setUpUseCases($eventBus, $dispatcher, $this->eventStore, $this->projectionStore);
    }

    #[Test]
    public function it_traces_only_what_follows_given(): void
    {
        $this->runUseCases(
            new UseCase()
                ->given(new StudentRegisteredEvent('1', 'John'), new ConfigurableTestCommand('2'))
                ->when(new ConfigurableTestCommand('3'))
                ->then(function (PublishedEvents $events): void {
                    $this->assertCount(1, $events);
                    $this->assertEquals(new StudentRegisteredEvent('3', 'Student 3'), $events->getAll()[0]->event);
                })
                ->then(function (UpdatedProjections $projections): void {
                    $this->assertEquals([new TestFooProjection('3')], $projections->getAll());
                }),
        );

        // The events of given() are published to the handlers too.
        $this->assertSame(['1', '2', '3'], $this->handled);
    }

    #[Test]
    public function it_provides_assertions_on_published_events_and_updated_projections(): void
    {
        $this->runUseCases(
            new UseCase()
                ->when(new ConfigurableTestCommand('1'), new ConfigurableTestCommand('2'))
                ->then(function (PublishedEvents $events): void {
                    $this->assertPublishedEventsContain(StudentRegisteredEvent::class, $events);
                    $this->assertPublishedEventsContainOnly(StudentRegisteredEvent::class, $events);
                    $this->assertPublishedEventsContainExactly([StudentRegisteredEvent::class => 2], $events);
                    $this->assertPublishedEventsDoNotContain(CourseCreatedEvent::class, $events);
                    $this->assertPublishedEventsCount(2, $events);
                })
                ->then(function (UpdatedProjections $projections): void {
                    $this->assertUpdatedProjectionsContain(TestFooProjection::class, $projections);
                    $this->assertUpdatedProjectionsContainOnly(TestFooProjection::class, $projections);
                    $this->assertUpdatedProjectionsContainExactly([TestFooProjection::class => 2], $projections);
                    $this->assertUpdatedProjectionsCount(2, $projections);
                }),
        );
    }

    #[Test]
    public function it_stores_the_given_events_as_they_are_and_commands_through_the_provider(): void
    {
        $this->runUseCases(
            new UseCase()
                ->given(
                    new StudentRegisteredEvent('1', 'John'),
                    new NewEvent(new StudentRegisteredEvent('2', 'Bill'), new Metadata()->with('tenantId', 'B')),
                    new ConfigurableTestCommand('3'),
                    fn (): EventInterface => new CourseCreatedEvent('A', 'FR101', 'French 101'),
                )
                ->then(function (EventStoreInterface $eventStore): void {
                    $stored = array_map(
                        fn (SequencedEvent $event): array => [$event->event::class, $event->metadata->toArray()],
                        $eventStore->fetch(new AllEvents())->events,
                    );
                    $this->assertSame(
                        [
                            [StudentRegisteredEvent::class, []],
                            [StudentRegisteredEvent::class, ['tenantId' => 'B']],
                            [StudentRegisteredEvent::class, ['tenantId' => 'A']],
                            [CourseCreatedEvent::class, []],
                        ],
                        $stored,
                    );
                }),
        );
    }

    #[Test]
    public function when_accepts_closures(): void
    {
        $this->runUseCases(
            new UseCase()
                ->when(function (EventStoreInterface $eventStore): void {
                    $model = $eventStore->loadModel(StudentRegistrationModel::class, new AllEvents());
                    $model->register('1', 'John');
                    $eventStore->storeChanges($model);
                })
                ->when(fn (): object => new ConfigurableTestCommand('2'))
                ->then(fn (PublishedEvents $events) => $this->assertCount(2, $events)),
        );
    }

    #[Test]
    public function it_runs_use_cases_in_order_on_the_same_application(): void
    {
        $this->runUseCases(
            new UseCase()->when(new ConfigurableTestCommand('1')),
            new UseCase()
                ->when(new ConfigurableTestCommand('2'))
                ->then(fn (PublishedEvents $events) => $this->assertCount(1, $events))
                ->then(fn (EventStoreInterface $eventStore) => $this->assertCount(2, $eventStore->fetch(new AllEvents()))),
        );
    }

    #[Test]
    public function it_expects_an_exception(): void
    {
        $this->runUseCases(
            new UseCase()
                ->when(new ConfigurableTestCommand('fail'))
                ->thenExpectException(DomainException::class),
            new UseCase()
                ->when(new ConfigurableTestCommand('fail'))
                ->thenExpectExceptionMessage('The command failed.'),
        );
    }

    #[Test]
    public function it_fails_when_the_expected_exception_is_not_thrown(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Exception ' . DomainException::class . ' was expected to be thrown.');

        $this->runUseCases(
            new UseCase()
                ->when(new ConfigurableTestCommand('1'))
                ->thenExpectException(DomainException::class),
        );
    }

    #[Test]
    public function it_fails_when_the_expected_exception_message_is_not_thrown(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('An exception with message "Another message." was expected to be thrown.');

        $this->runUseCases(
            new UseCase()
                ->when(new ConfigurableTestCommand('1'))
                ->thenExpectExceptionMessage('Another message.'),
        );
    }

    #[Test]
    public function it_lets_an_unexpected_exception_through(): void
    {
        $this->expectException(DomainException::class);

        $this->runUseCases(
            new UseCase()
                ->when(new ConfigurableTestCommand('fail'))
                ->thenExpectException(RuntimeException::class),
        );
    }

    #[Test]
    public function it_refuses_to_run_without_set_up(): void
    {
        $test = new class ('test') extends TestCase {
            use UseCaseTestHelpersTrait;

            public function runWithoutSetUp(UseCase $useCase): void
            {
                $this->runUseCases($useCase);
            }
        };
        $useCase = new UseCase();

        try {
            $test->runWithoutSetUp($useCase);
            $this->fail('runUseCases() should have been refused.');
        } catch (UseCasesNotSetUpException $e) {
            $this->assertStringContainsString('setUpUseCases()', $e->getMessage());
        }

        $this->runUseCases($useCase);
    }

    #[Test]
    public function a_use_case_never_run_throws_when_destroyed(): void
    {
        $useCase = new UseCase()->when(new ConfigurableTestCommand('1'));

        $this->expectException(UseCaseNotRunException::class);
        unset($useCase);
    }

    #[Test]
    public function use_cases_derived_from_a_common_base_are_checked_on_their_own(): void
    {
        $base = new UseCase()->given(new ConfigurableTestCommand('1'));
        $first = $base->when(new ConfigurableTestCommand('2'));
        $second = $base->when(new ConfigurableTestCommand('3'));

        $this->runUseCases($first, $second);

        // The command of the base runs with each use case.
        $this->assertCount(4, $this->eventStore->fetch(new AllEvents()));
    }

    private function projector(): EventHandlerInterface
    {
        return new class ($this->projectionStore, $this->handled) implements EventHandlerInterface {
            private ProjectionStore $projectionStore;

            /** @var list<string> */
            private array $handled;

            public function __construct(ProjectionStore $projectionStore, array &$handled)
            {
                $this->projectionStore = $projectionStore;
                $this->handled = &$handled;
            }

            public function handle(PendingEvent $event): void
            {
                /** @var StudentRegisteredEvent $registered */
                $registered = $event->event;
                $this->handled[] = $registered->getStudentId();
                $this->projectionStore->store(new TestFooProjection($registered->getStudentId()));
            }
        };
    }

    private function tenantProvider(): MetadataProviderInterface
    {
        return new class () implements MetadataProviderInterface {
            public function provide(EventInterface $event): Metadata
            {
                return new Metadata()->with('tenantId', 'A');
            }
        };
    }
}
