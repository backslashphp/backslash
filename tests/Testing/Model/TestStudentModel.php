<?php

declare(strict_types=1);

namespace Backslash\Testing\Model;

use Backslash\Event\Metadata;
use Backslash\EventStore\Query\Identifier;
use Backslash\EventStore\Query\Query;
use Backslash\Model\AbstractModel;
use Backslash\Shared\Event\CourseCreatedEvent;
use Backslash\Shared\Event\StudentNameChangedEvent;
use Backslash\Shared\Event\StudentRegisteredEvent;
use LogicException;

class TestStudentModel extends AbstractModel
{
    /** @var list<array<string, mixed>> */
    public array $replayedMetadata = [];

    private ?string $name = null;

    public static function getQuery(string $studentId): Query
    {
        return new Query(Identifier::is('studentId', $studentId));
    }

    public function changeName(string $studentId, string $name): void
    {
        if ($this->name === null) {
            throw new LogicException('The student is not registered.');
        }
        if ($name !== $this->name) {
            $this->record(new StudentNameChangedEvent($studentId, $this->name, $name));
        }
    }

    public function createCourse(): void
    {
        $this->record(new CourseCreatedEvent('A', 'FR101', 'French 101'));
    }

    protected function applyStudentRegisteredEvent(StudentRegisteredEvent $event, Metadata $metadata): void
    {
        $this->name = $event->getName();
        $this->replayedMetadata[] = $metadata->toArray();
    }

    protected function applyStudentNameChangedEvent(StudentNameChangedEvent $event, Metadata $metadata): void
    {
        $this->name = $event->getNew();
        $this->replayedMetadata[] = $metadata->toArray();
    }

    protected function applyCourseCreatedEvent(CourseCreatedEvent $event): void
    {
    }
}
