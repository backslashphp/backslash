<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

class FixedClock implements ClockInterface
{
    private DateTimeImmutable $now;

    public function __construct(DateTimeImmutable $now)
    {
        $this->now = $now;
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
