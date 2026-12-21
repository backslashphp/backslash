<?php

declare(strict_types=1);

namespace Backslash\Testing\Model;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;
use Backslash\Event\NewEvent;
use Backslash\EventStore\Query\AllEvents;
use Backslash\EventStore\Query\NoEvents;
use Backslash\MetadataProvider\MetadataProviderInterface;
use Backslash\Shared\Event\CourseCreatedEvent;
use Backslash\Shared\Event\StudentNameChangedEvent;
use Backslash\Shared\Event\StudentRegisteredEvent;
use LogicException;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ModelTestHelpersTraitTest extends TestCase
{
    use ModelTestHelpersTrait;

    #[Test]
    public function it_rebuilds_a_model_from_events_and_new_events(): void
    {
        $model = $this->rebuildModel(
            TestStudentModel::class,
            TestStudentModel::getQuery('1'),
            new StudentRegisteredEvent('1', 'John'),
            new NewEvent(new StudentNameChangedEvent('1', 'John', 'James'), new Metadata()->with('tenantId', 'A')),
        );

        $this->assertInstanceOf(TestStudentModel::class, $model);
        $this->assertSame([[], ['tenantId' => 'A']], $model->replayedMetadata);
    }

    #[Test]
    public function it_fails_when_a_given_event_does_not_match_the_selection(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage(CourseCreatedEvent::class);

        $this->rebuildModel(
            TestStudentModel::class,
            TestStudentModel::getQuery('1'),
            new CourseCreatedEvent('A', 'FR101', 'French 101'),
        );
    }

    #[Test]
    public function it_asserts_the_recorded_events(): void
    {
        $model = $this->rebuildModel(
            TestStudentModel::class,
            TestStudentModel::getQuery('1'),
            new StudentRegisteredEvent('1', 'John'),
        );

        $model->changeName('1', 'James');

        $this->assertModelRecorded($model, new StudentNameChangedEvent('1', 'John', 'James'));
    }

    #[Test]
    public function it_fails_when_the_recorded_events_differ(): void
    {
        $model = $this->rebuildModel(
            TestStudentModel::class,
            TestStudentModel::getQuery('1'),
            new StudentRegisteredEvent('1', 'John'),
        );
        $model->changeName('1', 'James');

        $this->expectException(AssertionFailedError::class);
        $this->assertModelRecorded($model, new StudentNameChangedEvent('1', 'John', 'Bill'));
    }

    #[Test]
    public function it_fails_when_more_events_were_recorded(): void
    {
        $model = $this->rebuildModel(TestStudentModel::class, new AllEvents(), new StudentRegisteredEvent('1', 'John'));
        $model->changeName('1', 'James');
        $model->createCourse();

        $this->expectException(AssertionFailedError::class);
        $this->assertModelRecorded($model, new StudentNameChangedEvent('1', 'John', 'James'));
    }

    #[Test]
    public function it_compares_the_metadata_of_an_expected_new_event(): void
    {
        $this->setModelMetadataProvider($this->tenantProvider('A'));
        $model = $this->rebuildModel(
            TestStudentModel::class,
            TestStudentModel::getQuery('1'),
            new StudentRegisteredEvent('1', 'John'),
        );
        $model->changeName('1', 'James');

        $this->assertModelRecorded(
            $model,
            new NewEvent(new StudentNameChangedEvent('1', 'John', 'James'), new Metadata()->with('tenantId', 'A')),
        );

        $this->expectException(AssertionFailedError::class);
        $this->assertModelRecorded(
            $model,
            new NewEvent(new StudentNameChangedEvent('1', 'John', 'James'), new Metadata()->with('tenantId', 'B')),
        );
    }

    #[Test]
    public function it_fails_when_a_recorded_event_is_not_covered_by_the_selection(): void
    {
        $model = $this->rebuildModel(
            TestStudentModel::class,
            TestStudentModel::getQuery('1'),
            new StudentRegisteredEvent('1', 'John'),
        );
        $model->createCourse();

        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('storeChanges() would refuse it');
        $this->assertModelRecorded($model, new CourseCreatedEvent('A', 'FR101', 'French 101'));
    }

    #[Test]
    public function it_does_not_check_the_coverage_with_no_events(): void
    {
        $model = $this->rebuildModel(TestStudentModel::class, new NoEvents());
        $model->createCourse();

        $this->assertModelRecorded($model, new CourseCreatedEvent('A', 'FR101', 'French 101'));
    }

    #[Test]
    public function it_asserts_that_nothing_was_recorded(): void
    {
        $model = $this->rebuildModel(
            TestStudentModel::class,
            TestStudentModel::getQuery('1'),
            new StudentRegisteredEvent('1', 'John'),
        );
        $model->changeName('1', 'John');

        $this->assertModelRecordedNothing($model);

        $model->changeName('1', 'James');
        $this->expectException(AssertionFailedError::class);
        $this->assertModelRecordedNothing($model);
    }

    #[Test]
    public function it_fails_with_a_model_it_did_not_rebuild(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('was not rebuilt with rebuildModel()');

        $this->assertModelRecordedNothing(new TestStudentModel());
    }

    #[Test]
    public function a_refusing_business_rule_is_tested_with_expect_exception(): void
    {
        $model = $this->rebuildModel(TestStudentModel::class, TestStudentModel::getQuery('1'));

        $this->expectException(LogicException::class);
        $model->changeName('1', 'James');
    }

    private function tenantProvider(string $tenantId): MetadataProviderInterface
    {
        return new class ($tenantId) implements MetadataProviderInterface {
            private string $tenantId;

            public function __construct(string $tenantId)
            {
                $this->tenantId = $tenantId;
            }

            public function provide(EventInterface $event): Metadata
            {
                return new Metadata()->with('tenantId', $this->tenantId);
            }
        };
    }
}
