<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;
use Backslash\Event\NewEvent;
use Backslash\Event\NewEvents;
use Backslash\EventBus\EventBus;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\Identifier;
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

    private EventStore $eventStore;

    protected function setUp(): void
    {
        $this->adapter = new InMemoryEventStoreAdapter();
        $this->eventStore = new EventStore($this->adapter, new EventBus());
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
        $eventStore = new EventStore($this->adapter, new EventBus(), metadataProvider: $provider);

        $model = $eventStore->loadModel(ReplayRecordingModel::class, new NoEvents());
        $model->recordEvent(new StudentRegisteredEvent('1', 'John'));

        $this->assertSame(['tenantId' => 'acme'], $model->getChanges()->first()->metadata->toArray());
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
