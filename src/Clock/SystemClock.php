<?php

declare(strict_types=1);

namespace Backslash\Clock;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

/**
 * Reads the time from the system. Used by default when the application does not provide its own clock.
 */
final class SystemClock implements ClockInterface
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}
