<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase\Constraint;

use Backslash\Testing\UseCase\UpdatedProjections;
use PHPUnit\Framework\Constraint\Constraint;

/**
 * Every updated projection is of the class. True as well when nothing was updated. Used by the assertions of
 * UseCaseTestHelpersTrait.
 *
 * @internal
 */
final class UpdatedProjectionsMustContainOnly extends Constraint
{
    private string $projectionFqcn;

    public function __construct(string $projectionFqcn)
    {
        $this->projectionFqcn = $projectionFqcn;
    }

    /**
     * @param UpdatedProjections $other
     */
    public function matches($other): bool
    {
        $result = true;
        foreach ($other->getAll() as $projection) {
            $result = $result && ($projection::class === $this->projectionFqcn);
        }
        return $result;
    }

    public function toString(): string
    {
        return "must contain only instances of {$this->projectionFqcn}";
    }

    protected function failureDescription($other): string
    {
        return 'updated projections ' . $this->toString();
    }
}
