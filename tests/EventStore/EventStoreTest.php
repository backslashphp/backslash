<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;
use Backslash\Event\NewEvent;
use Backslash\Event\NewEvents;
use Backslash\Event\PendingEvents;
use Backslash\Event\SequencedEvent;
use Backslash\Event\SequencedEvents;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\Identifier;
use Backslash\EventStore\Query\Metadata as MetadataFilter;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\MetadataProvider\MetadataProviderInterface;
use Backslash\Shared\Event\CourseCreatedEvent;
use Backslash\Shared\Event\StudentNameChangedEvent;
use Backslash\Shared\Event\StudentRegisteredEvent;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class EventStoreTest extends TestCase
{
    private InMemoryEventStoreAdapter $adapter;

    private RecordingEventBus $eventBus;

    private EventStore $eventStore;

    protected function setUp(): void
    {
        $this->adapter = new InMemoryEventStoreAdapter();
        $this->eventBus = new RecordingEventBus();
        $this->eventStore = new EventStore($this->adapter, $this->eventBus);
    }

    #[Test]
    public function it_replays_the_events_of_the_selection_in_order_with_their_metadata(): void
    {
        $this->given(new StudentRegisteredEvent('1', 'John'), new Metadata()->with('tenantId', 'acme'));
        $this->given(new CourseCreatedEvent('A', 'FR101', 'French 101'));
        $this->given(new StudentNameChangedEvent('1', 'John', 'James'));

        $model = $this->eventStore->loadModel(ReplayRecordingModel::class, new Query(Identifier::is('studentId', '1')));

        $this->assertInstanceOf(ReplayRecordingModel::class, $model);
        $this->assertEquals(
            [
                [new StudentRegisteredEvent('1', 'John'), ['tenantId' => 'acme']],
                [new StudentNameChangedEvent('1', 'John', 'James'), []],
            ],
            $model->applied,
        );
    }

    #[Test]
    public function it_replays_only_the_latest_events_in_chronological_order(): void
    {
        $this->given(new StudentRegisteredEvent('1', 'John'));
        $this->given(new StudentNameChangedEvent('1', 'John', 'James'));
        $this->given(new StudentNameChangedEvent('1', 'James', 'Jim'));

        $model = $this->eventStore->loadModel(ReplayRecordingModel::class, new AllEvents(), onlyLatest: 2);

        $this->assertEquals(
            [new StudentNameChangedEvent('1', 'John', 'James'), new StudentNameChangedEvent('1', 'James', 'Jim')],
            array_map(fn (array $applied): EventInterface => $applied[0], $model->applied),
        );
    }

    #[Test]
    public function it_refuses_only_latest_lower_than_one(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->eventStore->loadModel(ReplayRecordingModel::class, new AllEvents(), onlyLatest: 0);
    }

    #[Test]
    public function a_model_loaded_with_no_events_replays_nothing(): void
    {
        $this->given(new StudentRegisteredEvent('1', 'John'));

        $model = $this->eventStore->loadModel(ReplayRecordingModel::class, new NoEvents());

        $this->assertSame([], $model->applied);
    }

    #[Test]
    public function each_load_returns_a_new_instance(): void
    {
        $selection = new Query(Identifier::is('studentId', '1'));

        $this->assertNotSame(
            $this->eventStore->loadModel(ReplayRecordingModel::class, $selection),
            $this->eventStore->loadModel(ReplayRecordingModel::class, $selection),
        );
    }

    #[Test]
    public function it_injects_the_metadata_provider_into_the_model(): void
    {
        $provider = new class () implements MetadataProviderInterface {
            public function provide(EventInterface $event): Metadata
            {
                return new Metadata()->with('tenantId', 'acme');
            }
        };
        $eventStore = new EventStore($this->adapter, $this->eventBus, metadataProvider: $provider);

        $model = $eventStore->loadModel(ReplayRecordingModel::class, new NoEvents());
        $model->recordEvent(new StudentRegisteredEvent('1', 'John'));

        $this->assertSame(['tenantId' => 'acme'], $model->getChanges()->first()->metadata->toArray());
    }

    #[Test]
    public function it_appends_and_publishes_the_changes_with_the_time_of_the_clock(): void
    {
        $time = new DateTimeImmutable('2026-01-02T03:04:05+00:00');
        $eventStore = new EventStore($this->adapter, $this->eventBus, new FixedClock($time));
        $model = $eventStore->loadModel(ReplayRecordingModel::class, new Query(Identifier::is('studentId', '1')));
        $model->recordEvent(new StudentRegisteredEvent('1', 'John'));
        $model->recordEvent(new StudentNameChangedEvent('1', 'John', 'James'));

        $eventStore->storeChanges($model);

        $stored = $this->adapter->fetch(new AllEvents(), ReadOptions::forward());
        $this->assertCount(2, $stored);
        $this->assertEquals($time, $stored->first()->time);
        $this->assertEquals($time, $stored->last()->time);
        $this->assertCount(1, $this->eventBus->published);
        $published = $this->eventBus->published[0];
        $this->assertCount(2, $published);
        $this->assertEquals(new StudentRegisteredEvent('1', 'John'), $published->first()->event);
        $this->assertEquals(new StudentNameChangedEvent('1', 'John', 'James'), $published->last()->event);
        $this->assertEquals($time, $published->last()->time);
    }

    #[Test]
    public function it_clears_the_changes_of_the_stored_model(): void
    {
        $model = $this->eventStore->loadModel(ReplayRecordingModel::class, new AllEvents());
        $model->recordEvent(new StudentRegisteredEvent('1', 'John'));

        $this->eventStore->storeChanges($model);

        $this->assertTrue($model->getChanges()->isEmpty());
    }

    #[Test]
    public function it_refuses_a_model_stored_twice(): void
    {
        $model = $this->eventStore->loadModel(ReplayRecordingModel::class, new AllEvents());
        $this->eventStore->storeChanges($model);

        $this->expectException(ModelNotLoadedException::class);
        $this->eventStore->storeChanges($model);
    }

    #[Test]
    public function it_refuses_a_model_it_did_not_load(): void
    {
        $this->expectException(ModelNotLoadedException::class);
        $this->eventStore->storeChanges(new ReplayRecordingModel());
    }

    #[Test]
    public function it_refuses_an_event_not_covered_by_the_selection_and_writes_nothing(): void
    {
        $model = $this->eventStore->loadModel(ReplayRecordingModel::class, new Query(Identifier::is('studentId', '1')));
        $model->recordEvent(new StudentRegisteredEvent('1', 'John'));
        $model->recordEvent(new CourseCreatedEvent('A', 'FR101', 'French 101'));

        try {
            $this->eventStore->storeChanges($model);
            $this->fail('The changes should have been refused.');
        } catch (EventNotCoveredException $e) {
            $this->assertStringContainsString(CourseCreatedEvent::class, $e->getMessage());
        }

        $this->assertTrue($this->adapter->fetch(new AllEvents(), ReadOptions::forward())->isEmpty());
        $this->assertSame([], $this->eventBus->published);
    }

    #[Test]
    public function the_coverage_check_sees_the_metadata_of_the_provider(): void
    {
        $provider = new class () implements MetadataProviderInterface {
            public function provide(EventInterface $event): Metadata
            {
                return new Metadata()->with('tenantId', 'other');
            }
        };
        $eventStore = new EventStore($this->adapter, $this->eventBus, metadataProvider: $provider);
        $model = $eventStore->loadModel(
            ReplayRecordingModel::class,
            new Query(Identifier::is('studentId', '1'), MetadataFilter::is('tenantId', 'acme')),
        );
        $model->recordEvent(new StudentRegisteredEvent('1', 'John'));

        $this->expectException(EventNotCoveredException::class);
        $eventStore->storeChanges($model);
    }

    #[Test]
    public function no_events_disables_the_coverage_check(): void
    {
        $model = $this->eventStore->loadModel(ReplayRecordingModel::class, new NoEvents());
        $model->recordEvent(new CourseCreatedEvent('A', 'FR101', 'French 101'));

        $this->eventStore->storeChanges($model);

        $this->assertCount(1, $this->adapter->fetch(new AllEvents(), ReadOptions::forward()));
    }

    #[Test]
    public function it_detects_a_concurrent_decision(): void
    {
        $selection = new Query(Identifier::is('studentId', '1'));
        $first = $this->eventStore->loadModel(ReplayRecordingModel::class, $selection);
        $second = $this->eventStore->loadModel(ReplayRecordingModel::class, $selection);
        $first->recordEvent(new StudentRegisteredEvent('1', 'John'));
        $second->recordEvent(new StudentRegisteredEvent('1', 'Jane'));
        $this->eventStore->storeChanges($first);

        $this->expectException(ConcurrencyException::class);
        $this->eventStore->storeChanges($second);
    }

    #[Test]
    public function only_latest_keeps_the_protection_of_the_whole_selection(): void
    {
        $this->given(new StudentRegisteredEvent('1', 'John'));
        $this->given(new StudentNameChangedEvent('1', 'John', 'James'));
        $selection = new Query(Identifier::is('studentId', '1'));
        $model = $this->eventStore->loadModel(ReplayRecordingModel::class, $selection, onlyLatest: 1);
        $model->recordEvent(new StudentNameChangedEvent('1', 'James', 'Jim'));
        $this->given(new StudentNameChangedEvent('1', 'James', 'Joe'));

        $this->expectException(ConcurrencyException::class);
        $this->eventStore->storeChanges($model);
    }

    #[Test]
    public function it_refuses_an_adapter_that_returns_another_number_of_events(): void
    {
        $adapter = new class () implements AdapterInterface {
            private InMemoryEventStoreAdapter $inner;

            public function __construct()
            {
                $this->inner = new InMemoryEventStoreAdapter();
            }

            public function readForDecision(NoEvents|AllEvents|Query $selection, ?int $onlyLatest = null): DecisionRead
            {
                return $this->inner->readForDecision($selection, $onlyLatest);
            }

            public function fetch(NoEvents|AllEvents|Query $selection, ReadOptions $options): SequencedEvents
            {
                return $this->inner->fetch($selection, $options);
            }

            public function append(NewEvents $events, DateTimeImmutable $time, AppendCondition $condition): PendingEvents
            {
                $this->inner->append($events, $time, $condition);
                return new PendingEvents();
            }

            public function purge(): void
            {
            }
        };
        $eventStore = new EventStore($adapter, $this->eventBus);
        $model = $eventStore->loadModel(ReplayRecordingModel::class, new AllEvents());
        $model->recordEvent(new StudentRegisteredEvent('1', 'John'));

        $this->expectException(UnexpectedAppendResultException::class);
        $eventStore->storeChanges($model);
    }

    #[Test]
    public function fetch_reads_every_event_in_order_by_default(): void
    {
        $this->given(new StudentRegisteredEvent('1', 'John'));
        $this->given(new CourseCreatedEvent('A', 'FR101', 'French 101'));

        $events = $this->eventStore->fetch(new AllEvents());

        $this->assertEquals([1, 2], array_map(fn (SequencedEvent $event): int => $event->position->value, $events->events));
    }

    #[Test]
    public function fetch_passes_the_read_options_to_the_adapter(): void
    {
        $this->given(new StudentRegisteredEvent('1', 'John'));
        $this->given(new StudentNameChangedEvent('1', 'John', 'James'));
        $this->given(new CourseCreatedEvent('A', 'FR101', 'French 101'));

        $events = $this->eventStore->fetch(new Query(Identifier::is('studentId', '1')), ReadOptions::backwards(limit: 1));

        $this->assertEquals(new StudentNameChangedEvent('1', 'John', 'James'), $events->first()->event);
        $this->assertCount(1, $events);
    }

    #[Test]
    public function inspect_passes_every_event_in_order_across_pages(): void
    {
        foreach (range(1, 5) as $i) {
            $this->given(new StudentRegisteredEvent((string) $i, 'Student ' . $i));
        }
        $inspector = new TestInspector();

        $this->eventStore->inspect($inspector, pageSize: 2);

        $this->assertEquals([1, 2, 3, 4, 5], $inspector->positions);
    }

    #[Test]
    public function inspect_resumes_after_a_position(): void
    {
        foreach (range(1, 5) as $i) {
            $this->given(new StudentRegisteredEvent((string) $i, 'Student ' . $i));
        }
        $inspector = new TestInspector();

        $this->eventStore->inspect($inspector, after: new SequencePosition(3), pageSize: 2);

        $this->assertEquals([4, 5], $inspector->positions);
    }

    #[Test]
    public function inspect_reads_the_selection_of_the_inspector(): void
    {
        $this->given(new StudentRegisteredEvent('1', 'John'));
        $this->given(new CourseCreatedEvent('A', 'FR101', 'French 101'));
        $this->given(new StudentNameChangedEvent('1', 'John', 'James'));
        $inspected = [];
        $inspector = new CallableInspector(
            function (SequencedEvent $event) use (&$inspected): void {
                $inspected[] = $event->event;
            },
            new Query(Identifier::is('studentId', '1')),
        );

        $this->eventStore->inspect($inspector);

        $this->assertEquals(
            [new StudentRegisteredEvent('1', 'John'), new StudentNameChangedEvent('1', 'John', 'James')],
            $inspected,
        );
    }

    #[Test]
    public function inspect_refuses_a_page_size_lower_than_one(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->eventStore->inspect(new TestInspector(), pageSize: 0);
    }

    private function given(EventInterface $event, Metadata $metadata = new Metadata()): void
    {
        $this->adapter->append(
            new NewEvents(new NewEvent($event, $metadata)),
            new DateTimeImmutable(),
            new AppendCondition(new NoEvents()),
        );
    }
}
