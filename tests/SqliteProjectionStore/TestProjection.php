<?php

declare(strict_types=1);

namespace Backslash\SqliteProjectionStore;

use Backslash\Projection\ProjectionInterface;

class TestProjection implements ProjectionInterface
{
    private string $id;

    private string $value;

    public function __construct(string $id, string $value = '')
    {
        $this->id = $id;
        $this->value = $value;
    }

    public function getId(): string
    {
        return $this->id;
    }
}
