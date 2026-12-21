<?php

declare(strict_types=1);

namespace Backslash\Event;

use Backslash\EventStore\SequencePosition;
use Backslash\Shared\Event\StudentRegisteredEvent;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class EnvelopesTest extends TestCase
{
    #[Test]
    public function it_drops_the_position_of_a_sequenced_event(): void
    {
        $event = new StudentRegisteredEvent('1', 'John');
        $metadata = (new Metadata())->with('tenantId', 'A');
        $time = new DateTimeImmutable('2026-01-01T10:00:00+00:00');

        $pending = (new SequencedEvent($event, $metadata, $time, new SequencePosition(7)))->withoutPosition();

        $this->assertSame($event, $pending->event);
        $this->assertSame($metadata, $pending->metadata);
        $this->assertSame($time, $pending->time);
        $this->assertFalse(property_exists($pending, 'position'));
    }

    #[Test]
    public function it_does_not_let_a_handler_treat_a_pending_event_as_sequenced(): void
    {
        $this->assertNotContains(PendingEvent::class, class_parents(SequencedEvent::class));
        $this->assertNotContains(SequencedEvent::class, class_parents(PendingEvent::class));
    }

    #[Test]
    public function it_reads_a_collection_in_order(): void
    {
        $first = $this->sequenced(1);
        $last = $this->sequenced(2);
        $events = new SequencedEvents($first, $last);

        $this->assertCount(2, $events);
        $this->assertFalse($events->isEmpty());
        $this->assertSame($first, $events->first());
        $this->assertSame($last, $events->last());
        $this->assertSame([$first, $last], iterator_to_array($events));
        $this->assertSame([$first, $last], iterator_to_array($events), 'A collection can be read more than once.');
    }

    #[Test]
    public function it_handles_an_empty_collection(): void
    {
        $events = new NewEvents();

        $this->assertCount(0, $events);
        $this->assertTrue($events->isEmpty());
        $this->assertNull($events->first());
        $this->assertNull($events->last());
    }

    #[Test]
    public function it_keeps_new_and_pending_events_in_order(): void
    {
        $event = new StudentRegisteredEvent('1', 'John');
        $new = new NewEvent($event, new Metadata());
        $pending = new PendingEvent($event, new Metadata(), new DateTimeImmutable());

        $this->assertSame([$new], (new NewEvents($new))->events);
        $this->assertSame([$pending], (new PendingEvents($pending))->events);
    }

    private function sequenced(int $position): SequencedEvent
    {
        return new SequencedEvent(
            new StudentRegisteredEvent((string) $position, 'John'),
            new Metadata(),
            new DateTimeImmutable(),
            new SequencePosition($position),
        );
    }
}
