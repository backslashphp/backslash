<?php

declare(strict_types=1);

namespace Backslash\EventPublishingInspection;

use Backslash\Event\Metadata;
use Backslash\Event\NewEvent;
use Backslash\Event\NewEvents;
use Backslash\Event\PendingEvents;
use Backslash\Event\SequencedEvent;
use Backslash\EventBus\EventBus;
use Backslash\EventStore\AppendCondition;
use Backslash\EventStore\EventStore;
use Backslash\EventStore\InMemoryEventStoreAdapter;
use Backslash\EventStore\Query\EventClass;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\EventStore\RecordingEventBus;
use Backslash\EventStore\SequencePosition;
use Backslash\Shared\Event\CourseCreatedEvent;
use Backslash\Shared\Event\StudentRegisteredEvent;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class EventPublishingInspectorTest extends TestCase
{
    private EventStore $eventStore;

    private DateTimeImmutable $time;

    protected function setUp(): void
    {
        $this->time = new DateTimeImmutable('2026-01-02T03:04:05+00:00');
        $adapter = new InMemoryEventStoreAdapter();
        $adapter->append(
            new NewEvents(
                new NewEvent(new StudentRegisteredEvent('1', 'John'), new Metadata()->with('correlationId', 'abc')),
                new NewEvent(new StudentRegisteredEvent('2', 'Bill'), new Metadata()),
                new NewEvent(new CourseCreatedEvent('A', 'FR101', 'French 101'), new Metadata()),
            ),
            $this->time,
            new AppendCondition(new NoEvents()),
        );
        $this->eventStore = new EventStore($adapter, new EventBus());
    }

    #[Test]
    public function it_publishes_every_event_one_at_a_time_without_its_position(): void
    {
        $eventBus = new RecordingEventBus();

        $this->eventStore->inspect(new EventPublishingInspector($eventBus));

        $this->assertCount(3, $eventBus->published);
        foreach ($eventBus->published as $events) {
            $this->assertInstanceOf(PendingEvents::class, $events);
            $this->assertCount(1, $events);
        }
        $first = $eventBus->published[0]->first();
        $this->assertEquals(new StudentRegisteredEvent('1', 'John'), $first->event);
        $this->assertEquals(new Metadata()->with('correlationId', 'abc'), $first->metadata);
        $this->assertEquals($this->time, $first->time);
    }

    #[Test]
    public function it_publishes_only_the_events_of_its_selection(): void
    {
        $eventBus = new RecordingEventBus();

        $this->eventStore->inspect(
            new EventPublishingInspector($eventBus, new Query(EventClass::in(CourseCreatedEvent::class))),
        );

        $this->assertCount(1, $eventBus->published);
        $this->assertInstanceOf(CourseCreatedEvent::class, $eventBus->published[0]->first()->event);
    }

    #[Test]
    public function it_calls_the_callbacks_around_each_publication_with_the_position(): void
    {
        $eventBus = new RecordingEventBus();
        $output = [];
        $eventBus->onPublish = function (PendingEvents $events) use (&$output): void {
            $output[] = 'publish';
        };
        $before = function (SequencedEvent $event) use (&$output): void {
            $output[] = 'before ' . $event->position->value;
        };
        $after = function (SequencedEvent $event) use (&$output): void {
            $output[] = 'after ' . $event->position->value;
        };

        $this->eventStore->inspect(
            new EventPublishingInspector($eventBus, before: $before, after: $after),
            after: new SequencePosition(1),
        );

        $this->assertSame(['before 2', 'publish', 'after 2', 'before 3', 'publish', 'after 3'], $output);
    }
}
