<?php

declare(strict_types=1);

namespace Backslash\EventStoreReductionInspection;

use Backslash\Event\Metadata;
use Backslash\Event\RecordedEvent;
use Backslash\Event\RecordedEventStream;
use Backslash\EventStore\EventStore;
use Backslash\Shared\Event\CourseCreatedEvent;
use Backslash\Shared\Event\StudentRegisteredEvent;
use Backslash\Shared\SqliteEventStore\InMemorySqliteEventStoreFactory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use DateTimeImmutable;

class ReductionTest extends TestCase
{
    #[Test]
    public function it_reduces_events(): void
    {
        $eventStore = new EventStore(InMemorySqliteEventStoreFactory::build());
        $eventStore->append(new RecordedEventStream(
            RecordedEvent::create(new StudentRegisteredEvent('1', 'John'), new Metadata(), new DateTimeImmutable()),
            RecordedEvent::create(new CourseCreatedEvent('A', 'FR101', 'French 101'), new Metadata(), new DateTimeImmutable()),
        ), null, null);
        $reduction = new EventStoreReductionInspection($eventStore->getAdapter());

        $this->assertEquals(2, $reduction->inspect(new TestReducer()));
    }
}
