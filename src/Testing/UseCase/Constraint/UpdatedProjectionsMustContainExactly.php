<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase\Constraint;

use Backslash\Testing\UseCase\UpdatedProjections;
use PHPUnit\Framework\Constraint\Constraint;

/**
 * Updated projections contain exactly the given number of projections of the class. Used by the assertions of
 * UseCaseTestHelpersTrait.
 *
 * @internal
 */
final class UpdatedProjectionsMustContainExactly extends Constraint
{
    private int $count;

    private string $projectionFqcn;

    private int $found;

    public function __construct(int $count, string $projectionFqcn)
    {
        $this->count = $count;
        $this->projectionFqcn = $projectionFqcn;
        $this->found = 0;
    }

    /**
     * @param UpdatedProjections $other
     */
    public function matches($other): bool
    {
        $this->found = 0;
        foreach ($other->getAll() as $projection) {
            if ($projection::class === $this->projectionFqcn) {
                $this->found++;
            }
        }
        return $this->found === $this->count;
    }

    public function toString(): string
    {
        return "must contain exactly {$this->count} instance(s) of {$this->projectionFqcn}, found {$this->found}";
    }

    protected function failureDescription($other): string
    {
        return 'updated projections ' . $this->toString();
    }
}
