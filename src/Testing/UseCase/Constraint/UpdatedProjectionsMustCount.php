<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase\Constraint;

use Backslash\Testing\UseCase\UpdatedProjections;
use PHPUnit\Framework\Constraint\Constraint;

/**
 * Updated projections are exactly the given number, whatever their class. Used by the assertions of
 * UseCaseTestHelpersTrait.
 *
 * @internal
 */
final class UpdatedProjectionsMustCount extends Constraint
{
    private int $count;

    public function __construct(int $count)
    {
        $this->count = $count;
    }

    /**
     * @param UpdatedProjections $other
     */
    public function matches($other): bool
    {
        return count($other) === $this->count;
    }

    public function toString(): string
    {
        return "must count {$this->count} projection(s)";
    }

    protected function failureDescription($other): string
    {
        return 'updated projections ' . $this->toString();
    }
}
