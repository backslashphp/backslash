<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase\Constraint;

use Backslash\Testing\UseCase\UpdatedProjections;
use PHPUnit\Framework\Constraint\Constraint;

/**
 * Updated projections contain at least one projection of the class. Used by the assertions of
 * UseCaseTestHelpersTrait.
 *
 * @internal
 */
final class UpdatedProjectionsMustContain extends Constraint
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
        foreach ($other->getAll() as $projection) {
            if ($projection::class === $this->projectionFqcn) {
                return true;
            }
        }
        return false;
    }

    public function toString(): string
    {
        return "must contain instance of {$this->projectionFqcn}";
    }

    protected function failureDescription($other): string
    {
        return 'updated projections ' . $this->toString();
    }
}
