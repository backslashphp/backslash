<?php

declare(strict_types=1);

namespace Backslash\EventStore\Query;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata as EventMetadata;
use Backslash\Event\NewEvent;
use Backslash\Event\NewEvents;
use Backslash\Event\SequencedEvent;
use Backslash\EventStore\AppendCondition;
use Backslash\EventStore\ReadOptions;
use Backslash\Shared\Event\CourseCreatedEvent;
use Backslash\Shared\Event\StudentNameChangedEvent;
use Backslash\Shared\Event\StudentPreferredColorChangedEvent;
use Backslash\Shared\Event\StudentRegisteredEvent;
use Backslash\Shared\Event\StudentSubscribedToCourseEvent;
use Backslash\Shared\SqliteEventStore\InMemorySqliteEventStoreFactory;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class QueryMatcherTest extends TestCase
{
    #[Test]
    public function it_matches_nothing_with_no_events(): void
    {
        $this->assertFalse((new QueryMatcher())->matches(
            new NoEvents(),
            new StudentRegisteredEvent('1', 'John'),
            new EventMetadata(),
        ));
    }

    #[Test]
    public function it_matches_everything_with_all_events(): void
    {
        $this->assertTrue((new QueryMatcher())->matches(
            new AllEvents(),
            new StudentRegisteredEvent('1', 'John'),
            new EventMetadata(),
        ));
    }

    #[Test]
    #[DataProvider('queries')]
    public function it_matches_like_the_sqlite_event_store(Query $query): void
    {
        $events = self::events();

        $adapter = InMemorySqliteEventStoreFactory::build();
        $adapter->append(
            new NewEvents(...array_map(fn (array $event): NewEvent => new NewEvent($event[0], $event[1]), $events)),
            new DateTimeImmutable(),
            new AppendCondition(new NoEvents()),
        );
        $expected = array_map(
            fn (SequencedEvent $event): array => [$event->event, $event->metadata],
            $adapter->fetch($query, ReadOptions::forward())->events,
        );

        $matcher = new QueryMatcher();
        $actual = array_values(array_filter(
            $events,
            fn (array $event) => $matcher->matches($query, $event[0], $event[1]),
        ));

        $this->assertEquals($expected, $actual);
    }

    public static function queries(): iterable
    {
        yield 'one class' => [new Query(EventClass::in(StudentRegisteredEvent::class))];
        yield 'several classes' => [new Query(EventClass::in(StudentRegisteredEvent::class, CourseCreatedEvent::class))];
        yield 'one identifier' => [new Query(Identifier::is('studentId', '1'))];
        yield 'unknown identifier value' => [new Query(Identifier::is('studentId', '99'))];
        yield 'multi-valued identifier' => [new Query(Identifier::is('colors', 'green'))];
        yield 'identifiers combined with AND' => [
            new Query(Identifier::is('studentId', '1'), Identifier::is('courseId', 'MATH101')),
        ];
        yield 'class and identifier combined with AND' => [
            new Query(EventClass::in(StudentNameChangedEvent::class), Identifier::is('studentId', '2')),
        ];
        yield 'metadata' => [new Query(Metadata::is('tenantId', 'A'))];
        yield 'metadata and identifier combined with AND' => [
            new Query(Metadata::is('tenantId', 'B'), Identifier::is('studentId', '2')),
        ];
        yield 'items combined with OR' => [
            new Query(Identifier::is('courseId', 'MATH101'))->or(Identifier::is('studentId', '2')),
        ];
        yield 'filter added to an item' => [
            new Query(EventClass::in(StudentRegisteredEvent::class))->or(Metadata::is('tenantId', 'A')),
        ];
        yield 'case-sensitive values' => [new Query(Identifier::is('courseId', 'math101'))];
    }

    /** @return list<array{0: EventInterface, 1: EventMetadata}> */
    private static function events(): array
    {
        $tenantA = (new EventMetadata())->with('tenantId', 'A');
        $tenantB = (new EventMetadata())->with('tenantId', 'B');
        return [
            [new StudentRegisteredEvent('1', 'John'), $tenantA],
            [new StudentRegisteredEvent('2', 'Mary'), $tenantB],
            [new CourseCreatedEvent('MATH101', 'MATH101', 'Mathematics'), $tenantA],
            [new StudentSubscribedToCourseEvent('1', 'MATH101'), $tenantA],
            [new StudentNameChangedEvent('2', 'Mary', 'Anna'), $tenantB],
            [new StudentPreferredColorChangedEvent('1', ['blue', 'green']), new EventMetadata()],
        ];
    }
}
