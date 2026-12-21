<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\EventInterface;
use Backslash\Event\Metadata;
use Backslash\Model\AbstractModel;
use Backslash\Shared\Event\CourseCreatedEvent;
use Backslash\Shared\Event\StudentNameChangedEvent;
use Backslash\Shared\Event\StudentRegisteredEvent;

/**
 * Remembers the events it replays, with their metadata, and records the events a test gives it.
 */
class ReplayRecordingModel extends AbstractModel
{
    /** @var list<array{0: EventInterface, 1: array<string, string>}> */
    public array $applied = [];

    public function recordEvent(EventInterface $event): void
    {
        $this->record($event);
    }

    protected function applyStudentRegisteredEvent(StudentRegisteredEvent $event, Metadata $metadata): void
    {
        $this->applied[] = [$event, $metadata->toArray()];
    }

    protected function applyStudentNameChangedEvent(StudentNameChangedEvent $event, Metadata $metadata): void
    {
        $this->applied[] = [$event, $metadata->toArray()];
    }

    protected function applyCourseCreatedEvent(CourseCreatedEvent $event, Metadata $metadata): void
    {
        $this->applied[] = [$event, $metadata->toArray()];
    }
}
