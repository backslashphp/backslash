<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase\Constraint;

use Backslash\Testing\UseCase\PublishedEvents;
use PHPUnit\Framework\Constraint\Constraint;

final class PublishedEventsMustContainOnly extends Constraint
{
    private string $eventFqcn;

    public function __construct(string $eventFqcn)
    {
        $this->eventFqcn = $eventFqcn;
    }

    /**
     * @param PublishedEvents $other
     */
    public function matches($other): bool
    {
        $result = true;
        foreach ($other->getAll() as $publishedEvent) {
            $result = $result && ($publishedEvent->event::class === $this->eventFqcn);
        }
        return $result;
    }

    public function toString(): string
    {
        return "must contain only instances of {$this->eventFqcn}";
    }

    protected function failureDescription($other): string
    {
        return 'published events ' . $this->toString();
    }
}
