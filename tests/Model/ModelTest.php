<?php

declare(strict_types=1);

namespace Backslash\Model;

use Backslash\Event\EventInterface;
use Backslash\Event\Identifiers;
use Backslash\Event\Metadata;
use Backslash\Event\NewEvent;
use Backslash\Event\NewEvents;
use Backslash\MetadataProvider\MetadataProviderInterface;
use Backslash\Shared\Event\StudentNameChangedEvent;
use Backslash\Shared\Event\StudentRegisteredEvent;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ModelTest extends TestCase
{
    #[Test]
    public function a_model_with_its_own_constructor_records_events(): void
    {
        $model = new TestModel('initial');

        $model->register('1', 'John');

        $this->assertCount(1, $model->getChanges());
    }

    #[Test]
    public function changes_are_new_events_in_recording_order(): void
    {
        $model = new TestModel();

        $model->register('1', 'John');
        $model->changeName('James');

        $changes = $model->getChanges();
        $this->assertInstanceOf(NewEvents::class, $changes);
        $this->assertEquals(
            [new StudentRegisteredEvent('1', 'John'), new StudentNameChangedEvent('1', 'John', 'James')],
            array_map(fn (NewEvent $newEvent): EventInterface => $newEvent->event, $changes->events),
        );
    }

    #[Test]
    public function without_a_provider_new_events_have_empty_metadata(): void
    {
        $model = new TestModel();

        $model->register('1', 'John');

        $this->assertSame([], $model->getChanges()->first()->metadata->toArray());
        $this->assertSame([[]], $model->appliedMetadata);
    }

    #[Test]
    public function apply_receives_the_metadata_of_the_provider_when_recording(): void
    {
        $model = new TestModel();
        $model->setMetadataProvider(new FixedMetadataProvider(new Metadata()->with('tenantId', 'acme')));

        $model->register('1', 'John');

        $this->assertSame(['tenantId' => 'acme'], $model->getChanges()->first()->metadata->toArray());
        $this->assertSame([['tenantId' => 'acme']], $model->appliedMetadata);
    }

    #[Test]
    public function apply_receives_the_stored_metadata_during_the_replay(): void
    {
        $model = new TestModel();

        $model->applyEvent(new StudentRegisteredEvent('1', 'John'), new Metadata()->with('tenantId', 'acme'));

        $this->assertSame([['tenantId' => 'acme']], $model->appliedMetadata);
        $this->assertTrue($model->getChanges()->isEmpty());
    }

    #[Test]
    public function the_replay_rebuilds_the_state(): void
    {
        $model = new TestModel();
        $model->applyEvent(new StudentRegisteredEvent('1', 'John'), new Metadata());

        $model->changeName('James');

        $this->assertEquals(
            new StudentNameChangedEvent('1', 'John', 'James'),
            $model->getChanges()->first()->event,
        );
    }

    #[Test]
    public function an_event_without_apply_method_is_ignored(): void
    {
        $model = new TestModel();

        $model->applyEvent(new UnhandledEvent(), new Metadata());

        $this->assertSame([], $model->appliedMetadata);
    }

    #[Test]
    public function it_clears_changes(): void
    {
        $model = new TestModel();
        $model->register('1', 'John');

        $model->clearChanges();

        $this->assertTrue($model->getChanges()->isEmpty());
    }
}

class TestModel extends AbstractModel
{
    /** @var list<array<string, mixed>> */
    public array $appliedMetadata;

    private string $label;

    private string $studentId = '';

    private string $name = '';

    public function __construct(string $label = '')
    {
        $this->label = $label;
        $this->appliedMetadata = [];
    }

    public function register(string $studentId, string $name): void
    {
        $this->record(new StudentRegisteredEvent($studentId, $name));
    }

    public function changeName(string $name): void
    {
        $this->record(new StudentNameChangedEvent($this->studentId, $this->name, $name));
    }

    protected function applyStudentRegisteredEvent(StudentRegisteredEvent $event, Metadata $metadata): void
    {
        $this->studentId = $event->getStudentId();
        $this->name = $event->getName();
        $this->appliedMetadata[] = $metadata->toArray();
    }

    protected function applyStudentNameChangedEvent(StudentNameChangedEvent $event, Metadata $metadata): void
    {
        $this->name = $event->getNew();
        $this->appliedMetadata[] = $metadata->toArray();
    }
}

final class FixedMetadataProvider implements MetadataProviderInterface
{
    private Metadata $metadata;

    public function __construct(Metadata $metadata)
    {
        $this->metadata = $metadata;
    }

    public function provide(EventInterface $event): Metadata
    {
        return $this->metadata;
    }
}

final class UnhandledEvent implements EventInterface
{
    public function getIdentifiers(): Identifiers
    {
        return new Identifiers();
    }

    public function toArray(): array
    {
        return [];
    }

    public static function fromArray(array $data): self
    {
        return new self();
    }
}
