<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase;

use Backslash\Projection\ProjectionInterface;
use Countable;

/**
 * The projections stored in the projection store by the when() part of a use case, in the order they were stored.
 */
final class UpdatedProjections implements Countable
{
    /** @var ProjectionInterface[] */
    private array $updatedProjections;

    public function __construct(array $updatedProjections)
    {
        $this->updatedProjections = $updatedProjections;
    }

    public function count(): int
    {
        return count($this->updatedProjections);
    }

    /** @return ProjectionInterface[] */
    public function getAll(): array
    {
        return $this->updatedProjections;
    }

    /**
     * Returns the updated projections of the class. Several instances of a class can be updated by one use case.
     *
     * @return ProjectionInterface[]
     */
    public function getAllOf(string $fqcn): array
    {
        return array_values(array_filter(
            $this->updatedProjections,
            fn (ProjectionInterface $item) => $item::class === $fqcn,
        ));
    }
}
