<?php

declare(strict_types=1);

namespace Backslash\Shared\Event;

use Backslash\Event\EventInterface;
use Backslash\Event\Tags;
use Backslash\Event\ToArrayTrait;

class StudentRegisteredEvent implements EventInterface
{
    use ToArrayTrait;

    private string $studentId;

    private string $name;

    public function __construct(string $studentId, string $name)
    {
        $this->studentId = $studentId;
        $this->name = $name;
    }

    public function getTags(): Tags
    {
        return new Tags([
            'studentId' => $this->studentId,
        ]);
    }

    public function getStudentId(): string
    {
        return $this->studentId;
    }

    public function getName(): string
    {
        return $this->name;
    }
}
