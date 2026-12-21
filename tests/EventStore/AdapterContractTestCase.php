<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;
use Backslash\Event\NewEvent;
use Backslash\Event\NewEvents;
use Backslash\Event\PendingEvent;
use Backslash\Event\SequencedEvent;
use Backslash\Event\SequencedEvents;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\EventClass;
use Backslash\EventStore\Query\Identifier;
use Backslash\EventStore\Query\Metadata as MetadataFilter;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\Shared\Event\CourseCreatedEvent;
use Backslash\Shared\Event\StudentNameChangedEvent;
use Backslash\Shared\Event\StudentPreferredColorChangedEvent;
use Backslash\Shared\Event\StudentRegisteredEvent;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The contract of AdapterInterface, run on every adapter shipped with Backslash, so that they all behave the same.
 */
abstract class AdapterContractTestCase extends TestCase
{
    protected AdapterInterface $adapter;

    protected function setUp(): void
    {
        $this->adapter = $this->createAdapter();
    }

    #[Test]
    public function append_returns_one_pending_event_per_new_event_with_the_proposed_time(): void
    {
        $time = new DateTimeImmutable('2026-01-02T03:04:05.123456+00:00');
        $metadata = new Metadata()->with('tenantId', 'acme');

        $pendingEvents = $this->adapter->append(
            new NewEvents(
                new NewEvent(new StudentRegisteredEvent('1', 'John'), $metadata),
                new NewEvent(new CourseCreatedEvent('A', 'FR101', 'French 101'), new Metadata()),
            ),
            $time,
            new AppendCondition(new NoEvents()),
        );

        $this->assertCount(2, $pendingEvents);
        $this->assertEquals(new StudentRegisteredEvent('1', 'John'), $pendingEvents->events[0]->event);
        $this->assertEquals($metadata, $pendingEvents->events[0]->metadata);
        $this->assertEquals(new CourseCreatedEvent('A', 'FR101', 'French 101'), $pendingEvents->events[1]->event);
        $this->assertEquals($time, $pendingEvents->events[0]->time);
        $this->assertEquals($time, $pendingEvents->events[1]->time);
    }

    #[Test]
    public function append_of_no_event_returns_nothing(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'));

        $pendingEvents = $this->adapter->append(
            new NewEvents(),
            new DateTimeImmutable(),
            new AppendCondition(new AllEvents()),
        );

        $this->assertTrue($pendingEvents->isEmpty());
    }

    #[Test]
    public function a_no_events_condition_never_fails(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'));

        $this->append(new StudentRegisteredEvent('1', 'John'), new AppendCondition(new NoEvents()));

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function an_all_events_condition_succeeds_on_an_empty_store(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'), new AppendCondition(new AllEvents()));

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function an_all_events_condition_fails_if_any_event_follows_its_position(): void
    {
        $this->append(new CourseCreatedEvent('A', 'FR101', 'French 101'));

        $this->expectException(ConcurrencyException::class);
        $this->append(new StudentRegisteredEvent('1', 'John'), new AppendCondition(new AllEvents()));
    }

    #[Test]
    public function an_all_events_condition_succeeds_after_the_last_position(): void
    {
        $this->append(new CourseCreatedEvent('A', 'FR101', 'French 101'));
        $this->append(new CourseCreatedEvent('B', 'FR102', 'French 102'));

        $this->append(
            new StudentRegisteredEvent('1', 'John'),
            new AppendCondition(new AllEvents(), new SequencePosition(2)),
        );

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function a_query_condition_fails_if_a_matching_event_follows_its_position(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'));

        $this->expectException(ConcurrencyException::class);
        $this->append(
            new StudentNameChangedEvent('1', 'John', 'James'),
            new AppendCondition(new Query(Identifier::is('studentId', '1'))),
        );
    }

    #[Test]
    public function a_query_condition_ignores_events_that_do_not_match(): void
    {
        $this->append(new StudentRegisteredEvent('2', 'Mary'));
        $this->append(new CourseCreatedEvent('A', 'FR101', 'French 101'));

        $this->append(
            new StudentRegisteredEvent('1', 'John'),
            new AppendCondition(new Query(Identifier::is('studentId', '1'))),
        );

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function a_query_condition_ignores_matching_events_up_to_its_position(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'));
        $this->append(new CourseCreatedEvent('A', 'FR101', 'French 101'));

        $this->append(
            new StudentNameChangedEvent('1', 'John', 'James'),
            new AppendCondition(new Query(Identifier::is('studentId', '1')), new SequencePosition(1)),
        );

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function a_query_condition_filters_on_event_classes_and_metadata(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'), metadata: new Metadata()->with('tenantId', 'acme'));
        $condition = new AppendCondition(new Query(
            EventClass::in(StudentRegisteredEvent::class),
            Identifier::is('studentId', '1'),
            MetadataFilter::is('tenantId', 'other'),
        ));

        $this->append(new StudentRegisteredEvent('1', 'John'), $condition);

        $this->expectException(ConcurrencyException::class);
        $this->append(new StudentRegisteredEvent('1', 'John'), new AppendCondition(new Query(
            EventClass::in(StudentRegisteredEvent::class),
            MetadataFilter::is('tenantId', 'acme'),
        )));
    }

    #[Test]
    public function a_failed_append_writes_nothing(): void
    {
        $this->append(new CourseCreatedEvent('A', 'FR101', 'French 101'));

        try {
            $this->append(
                new StudentRegisteredEvent('1', 'John'),
                new AppendCondition(new Query(Identifier::is('courseId', 'A'))),
            );
            $this->fail('The append should have failed.');
        } catch (ConcurrencyException) {
        }

        $this->append(
            new StudentRegisteredEvent('1', 'John'),
            new AppendCondition(new Query(Identifier::is('studentId', '1'))),
        );
        $this->addToAssertionCount(1);
    }

    #[Test]
    public function the_concurrency_exception_names_the_position(): void
    {
        $this->append(new CourseCreatedEvent('A', 'FR101', 'French 101'));

        $this->expectException(ConcurrencyException::class);
        $this->expectExceptionMessage('after position 0');
        $this->append(new StudentRegisteredEvent('1', 'John'), new AppendCondition(new AllEvents()));
    }

    #[Test]
    public function it_appends_a_large_batch(): void
    {
        $events = array_map(
            fn (int $i): NewEvent => new NewEvent(new StudentRegisteredEvent((string) $i, 'Student ' . $i), new Metadata()),
            range(1, 1000),
        );

        $pendingEvents = $this->adapter->append(
            new NewEvents(...$events),
            new DateTimeImmutable(),
            new AppendCondition(new AllEvents()),
        );

        $this->assertCount(1000, $pendingEvents);
        $this->assertEquals(new StudentRegisteredEvent('1000', 'Student 1000'), $pendingEvents->last()->event);
    }

    #[Test]
    public function purge_deletes_every_event(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'));
        $this->append(new CourseCreatedEvent('A', 'FR101', 'French 101'));

        $this->adapter->purge();

        $this->append(new StudentRegisteredEvent('1', 'John'), new AppendCondition(new AllEvents()));
        $this->addToAssertionCount(1);
    }

    #[Test]
    public function a_decision_read_of_no_events_reads_nothing_with_head_zero(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'));

        $read = $this->adapter->readForDecision(new NoEvents());

        $this->assertTrue($read->events->isEmpty());
        $this->assertEquals(new SequencePosition(0), $read->head);
    }

    #[Test]
    public function a_decision_read_of_an_empty_store_has_head_zero(): void
    {
        $read = $this->adapter->readForDecision(new AllEvents());

        $this->assertTrue($read->events->isEmpty());
        $this->assertEquals(new SequencePosition(0), $read->head);
    }

    #[Test]
    public function a_decision_read_returns_events_in_order_with_metadata_and_time(): void
    {
        $time = new DateTimeImmutable('2026-01-02T03:04:05.123456-05:00');
        $metadata = new Metadata()->with('tenantId', 'acme');
        $this->adapter->append(
            new NewEvents(
                new NewEvent(new StudentRegisteredEvent('1', 'John'), $metadata),
                new NewEvent(new CourseCreatedEvent('A', 'FR101', 'French 101'), new Metadata()),
            ),
            $time,
            new AppendCondition(new NoEvents()),
        );
        $this->append(new StudentNameChangedEvent('1', 'John', 'James'));

        $read = $this->adapter->readForDecision(new AllEvents());

        $this->assertEquals(
            [
                new StudentRegisteredEvent('1', 'John'),
                new CourseCreatedEvent('A', 'FR101', 'French 101'),
                new StudentNameChangedEvent('1', 'John', 'James'),
            ],
            array_map(fn (PendingEvent $event): EventInterface => $event->event, $read->events->events),
        );
        $this->assertEquals($metadata, $read->events->first()->metadata);
        $this->assertEquals($time, $read->events->first()->time);
        $this->assertEquals(new SequencePosition(3), $read->head);
    }

    #[Test]
    public function a_decision_read_filters_with_the_query_and_returns_the_global_head(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'));
        $this->append(new StudentRegisteredEvent('2', 'Mary'));
        $this->append(new CourseCreatedEvent('A', 'FR101', 'French 101'));

        $read = $this->adapter->readForDecision(new Query(Identifier::is('studentId', '1')));

        $this->assertCount(1, $read->events);
        $this->assertEquals(new StudentRegisteredEvent('1', 'John'), $read->events->first()->event);
        $this->assertEquals(new SequencePosition(3), $read->head);
    }

    #[Test]
    public function a_decision_read_matches_one_value_of_a_multi_valued_identifier(): void
    {
        $this->append(new StudentPreferredColorChangedEvent('1', ['blue', 'green']));
        $this->append(new StudentPreferredColorChangedEvent('2', ['red']));

        $read = $this->adapter->readForDecision(new Query(Identifier::is('colors', 'green')));

        $this->assertCount(1, $read->events);
        $this->assertEquals(new StudentPreferredColorChangedEvent('1', ['blue', 'green']), $read->events->first()->event);
    }

    #[Test]
    public function a_decision_read_of_the_latest_returns_the_most_recent_first(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'));
        $this->append(new StudentNameChangedEvent('1', 'John', 'James'));
        $this->append(new StudentNameChangedEvent('1', 'James', 'Jim'));
        $this->append(new CourseCreatedEvent('A', 'FR101', 'French 101'));

        $read = $this->adapter->readForDecision(new Query(Identifier::is('studentId', '1')), onlyLatest: 2);

        $this->assertEquals(
            [new StudentNameChangedEvent('1', 'James', 'Jim'), new StudentNameChangedEvent('1', 'John', 'James')],
            array_map(fn (PendingEvent $event): EventInterface => $event->event, $read->events->events),
        );
        $this->assertEquals(new SequencePosition(4), $read->head);
    }

    #[Test]
    public function a_decision_read_of_more_latest_than_stored_returns_them_all(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'));
        $this->append(new StudentNameChangedEvent('1', 'John', 'James'));

        $read = $this->adapter->readForDecision(new AllEvents(), onlyLatest: 10);

        $this->assertEquals(
            [new StudentNameChangedEvent('1', 'John', 'James'), new StudentRegisteredEvent('1', 'John')],
            array_map(fn (PendingEvent $event): EventInterface => $event->event, $read->events->events),
        );
    }

    #[Test]
    public function the_head_is_a_valid_append_position(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'));
        $this->append(new CourseCreatedEvent('A', 'FR101', 'French 101'));
        $query = new Query(Identifier::is('studentId', '1'));
        $read = $this->adapter->readForDecision($query);

        $this->append(new StudentNameChangedEvent('1', 'John', 'James'), new AppendCondition($query, $read->head));

        $this->expectException(ConcurrencyException::class);
        $this->append(new StudentNameChangedEvent('1', 'John', 'Jim'), new AppendCondition($query, $read->head));
    }

    #[Test]
    public function the_head_is_zero_after_a_purge(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'));

        $this->adapter->purge();

        $this->assertEquals(new SequencePosition(0), $this->adapter->readForDecision(new AllEvents())->head);
    }

    #[Test]
    public function a_fetch_of_no_events_reads_nothing(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'));

        $this->assertTrue($this->adapter->fetch(new NoEvents(), ReadOptions::forward())->isEmpty());
    }

    #[Test]
    public function a_fetch_returns_events_in_order_with_their_positions(): void
    {
        $time = new DateTimeImmutable('2026-01-02T03:04:05.123456+00:00');
        $metadata = new Metadata()->with('tenantId', 'acme');
        $this->adapter->append(
            new NewEvents(
                new NewEvent(new StudentRegisteredEvent('1', 'John'), $metadata),
                new NewEvent(new CourseCreatedEvent('A', 'FR101', 'French 101'), new Metadata()),
            ),
            $time,
            new AppendCondition(new NoEvents()),
        );
        $this->append(new StudentNameChangedEvent('1', 'John', 'James'));

        $events = $this->adapter->fetch(new AllEvents(), ReadOptions::forward());

        $this->assertEquals([1, 2, 3], $this->positions($events));
        $this->assertEquals(new StudentRegisteredEvent('1', 'John'), $events->first()->event);
        $this->assertEquals($metadata, $events->first()->metadata);
        $this->assertEquals($time, $events->first()->time);
        $this->assertEquals(new StudentNameChangedEvent('1', 'John', 'James'), $events->last()->event);
    }

    #[Test]
    public function a_fetch_filters_with_the_query(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'));
        $this->append(new CourseCreatedEvent('A', 'FR101', 'French 101'));
        $this->append(new StudentNameChangedEvent('1', 'John', 'James'));

        $events = $this->adapter->fetch(new Query(Identifier::is('studentId', '1')), ReadOptions::forward());

        $this->assertEquals([1, 3], $this->positions($events));
    }

    #[Test]
    public function a_forward_fetch_reads_after_an_exclusive_position(): void
    {
        $this->appendStudents(5);

        $events = $this->adapter->fetch(new AllEvents(), ReadOptions::forward(new SequencePosition(2)));

        $this->assertEquals([3, 4, 5], $this->positions($events));
    }

    #[Test]
    public function a_forward_fetch_reads_at_most_the_limit(): void
    {
        $this->appendStudents(5);

        $events = $this->adapter->fetch(new AllEvents(), ReadOptions::forward(new SequencePosition(1), limit: 2));

        $this->assertEquals([2, 3], $this->positions($events));
    }

    #[Test]
    public function forward_fetches_read_every_event_by_pages(): void
    {
        $this->appendStudents(7);

        $positions = [];
        $after = new SequencePosition(0);
        do {
            $events = $this->adapter->fetch(new AllEvents(), ReadOptions::forward($after, limit: 3));
            $positions = [...$positions, ...$this->positions($events)];
            $after = $events->last()?->position ?? $after;
        } while (count($events) === 3);

        $this->assertEquals([1, 2, 3, 4, 5, 6, 7], $positions);
    }

    #[Test]
    public function a_backwards_fetch_returns_the_most_recent_first(): void
    {
        $this->appendStudents(5);

        $this->assertEquals([5, 4, 3, 2, 1], $this->positions($this->adapter->fetch(new AllEvents(), ReadOptions::backwards())));
        $this->assertEquals([5, 4], $this->positions($this->adapter->fetch(new AllEvents(), ReadOptions::backwards(limit: 2))));
    }

    #[Test]
    public function a_backwards_fetch_filters_with_the_query(): void
    {
        $this->append(new StudentRegisteredEvent('1', 'John'));
        $this->append(new StudentNameChangedEvent('1', 'John', 'James'));
        $this->append(new CourseCreatedEvent('A', 'FR101', 'French 101'));

        $events = $this->adapter->fetch(
            new Query(EventClass::in(StudentRegisteredEvent::class, StudentNameChangedEvent::class)),
            ReadOptions::backwards(limit: 1),
        );

        $this->assertEquals([2], $this->positions($events));
    }

    #[Test]
    public function positions_continue_after_a_purge(): void
    {
        $this->appendStudents(2);

        $this->adapter->purge();
        $this->append(new StudentRegisteredEvent('3', 'Student 3'));

        $this->assertEquals([3], $this->positions($this->adapter->fetch(new AllEvents(), ReadOptions::forward())));
    }

    abstract protected function createAdapter(): AdapterInterface;

    protected function append(
        EventInterface $event,
        AppendCondition $condition = new AppendCondition(new NoEvents()),
        Metadata $metadata = new Metadata(),
    ): void {
        $this->adapter->append(new NewEvents(new NewEvent($event, $metadata)), new DateTimeImmutable(), $condition);
    }

    protected function appendStudents(int $count): void
    {
        foreach (range(1, $count) as $i) {
            $this->append(new StudentRegisteredEvent((string) $i, 'Student ' . $i));
        }
    }

    /** @return list<int> */
    protected function positions(SequencedEvents $events): array
    {
        return array_map(fn (SequencedEvent $event): int => $event->position->value, $events->events);
    }
}
