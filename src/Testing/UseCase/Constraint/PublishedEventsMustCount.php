<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase\Constraint;

use Backslash\Testing\UseCase\PublishedEvents;
use PHPUnit\Framework\Constraint\Constraint;

/**
 * Published events are exactly the given number, whatever their class. Used by the assertions of
 * UseCaseTestHelpersTrait.
 *
 * @internal
 */
final class PublishedEventsMustCount extends Constraint
{
    private int $count;

    public function __construct(int $count)
    {
        $this->count = $count;
    }

    /**
     * @param PublishedEvents $other
     */
    public function matches($other): bool
    {
        return count($other) === $this->count;
    }

    public function toString(): string
    {
        return "must count {$this->count} event(s)";
    }

    protected function failureDescription($other): string
    {
        return 'published events ' . $this->toString();
    }
}
