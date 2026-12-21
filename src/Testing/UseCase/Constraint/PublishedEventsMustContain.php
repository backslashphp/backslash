<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase\Constraint;

use Backslash\Testing\UseCase\PublishedEvents;
use PHPUnit\Framework\Constraint\Constraint;

/**
 * Published events contain at least one event of the class. Used by the assertions of
 * UseCaseTestHelpersTrait.
 *
 * @internal
 */
final class PublishedEventsMustContain extends Constraint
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
        foreach ($other->getAll() as $publishedEvent) {
            if ($publishedEvent->event::class === $this->eventFqcn) {
                return true;
            }
        }
        return false;
    }

    public function toString(): string
    {
        return "must contain instance of {$this->eventFqcn}";
    }

    protected function failureDescription($other): string
    {
        return 'published events ' . $this->toString();
    }
}
