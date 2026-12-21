<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase\Constraint;

use Backslash\Testing\UseCase\PublishedEvents;
use PHPUnit\Framework\Constraint\Constraint;

/**
 * Published events contain exactly the given number of events of the class. Used by the assertions of
 * UseCaseTestHelpersTrait.
 *
 * @internal
 */
final class PublishedEventsMustContainExactly extends Constraint
{
    private int $count;

    private string $eventFqcn;

    private int $found;

    public function __construct(int $count, string $eventFqcn)
    {
        $this->count = $count;
        $this->eventFqcn = $eventFqcn;
        $this->found = 0;
    }

    /**
     * @param PublishedEvents $other
     */
    public function matches($other): bool
    {
        $this->found = 0;
        foreach ($other->getAll() as $publishedEvent) {
            if ($publishedEvent->event::class === $this->eventFqcn) {
                $this->found++;
            }
        }
        return $this->found === $this->count;
    }

    public function toString(): string
    {
        return "contain exactly {$this->count} instance(s) of {$this->eventFqcn}, found {$this->found}";
    }

    protected function failureDescription($other): string
    {
        return 'published events ' . $this->toString();
    }
}
