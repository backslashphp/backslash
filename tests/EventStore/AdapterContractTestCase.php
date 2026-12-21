<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;
use Backslash\Event\NewEvent;
use Backslash\Event\NewEvents;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\EventClass;
use Backslash\EventStore\Query\Identifier;
use Backslash\EventStore\Query\Metadata as MetadataFilter;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\Shared\Event\CourseCreatedEvent;
use Backslash\Shared\Event\StudentNameChangedEvent;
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

    abstract protected function createAdapter(): AdapterInterface;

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

    protected function append(
        EventInterface $event,
        AppendCondition $condition = new AppendCondition(new NoEvents()),
        Metadata $metadata = new Metadata(),
    ): void {
        $this->adapter->append(new NewEvents(new NewEvent($event, $metadata)), new DateTimeImmutable(), $condition);
    }
}
