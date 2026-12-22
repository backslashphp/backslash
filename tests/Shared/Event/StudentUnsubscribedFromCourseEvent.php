<?php

declare(strict_types=1);

namespace Backslash\Shared\Event;

use Backslash\Event\EventInterface;
use Backslash\Event\Tags;
use Backslash\Event\ToArrayTrait;

class StudentUnsubscribedFromCourseEvent implements EventInterface
{
    use ToArrayTrait;

    private string $studentId;

    private string $courseId;

    public function __construct(string $studentId, string $courseId)
    {
        $this->studentId = $studentId;
        $this->courseId = $courseId;
    }

    public function getTags(): Tags
    {
        return new Tags([
            'studentId' => $this->studentId,
            'courseId' => $this->courseId,
        ]);
    }

    public function getStudentId(): string
    {
        return $this->studentId;
    }

    public function getCourseId(): string
    {
        return $this->courseId;
    }
}
