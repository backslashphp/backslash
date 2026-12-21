<?php

declare(strict_types=1);

namespace Backslash\EventStoreReductionInspection;

use Backslash\Event\Metadata;
use Backslash\Event\NewEvent;
use Backslash\Event\NewEvents;
use Backslash\EventBus\EventBus;
use Backslash\EventStore\AppendCondition;
use Backslash\EventStore\EventStore;
use Backslash\EventStore\InMemoryEventStoreAdapter;
use Backslash\EventStore\Query\EventClass;
use Backslash\EventStore\Query\NoEvents;
use Backslash\EventStore\Query\Query;
use Backslash\Shared\Event\CourseCreatedEvent;
use Backslash\Shared\Event\StudentRegisteredEvent;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ReductionTest extends TestCase
{
    private EventStore $eventStore;

    protected function setUp(): void
    {
        $adapter = new InMemoryEventStoreAdapter();
        $adapter->append(
            new NewEvents(
                new NewEvent(new StudentRegisteredEvent('1', 'John'), new Metadata()),
                new NewEvent(new CourseCreatedEvent('A', 'FR101', 'French 101'), new Metadata()),
            ),
            new DateTimeImmutable(),
            new AppendCondition(new NoEvents()),
        );
        $this->eventStore = new EventStore($adapter, new EventBus());
    }

    #[Test]
    public function it_reduces_events(): void
    {
        $reduction = new EventStoreReductionInspection($this->eventStore);

        $this->assertEquals(2, $reduction->inspect(new TestReducer()));
    }

    #[Test]
    public function it_reduces_only_the_events_of_the_reducer_selection(): void
    {
        $reduction = new EventStoreReductionInspection($this->eventStore);

        $this->assertEquals(1, $reduction->inspect(new TestReducer(new Query(EventClass::in(CourseCreatedEvent::class)))));
    }

    #[Test]
    public function it_resets_the_reducer_before_each_reduction(): void
    {
        $reduction = new EventStoreReductionInspection($this->eventStore);
        $reducer = new TestReducer();
        $reduction->inspect($reducer);

        $this->assertEquals(2, $reduction->inspect($reducer));
    }
}
