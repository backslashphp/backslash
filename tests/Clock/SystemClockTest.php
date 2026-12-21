<?php

declare(strict_types=1);

namespace Backslash\Clock;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SystemClockTest extends TestCase
{
    #[Test]
    public function it_returns_the_current_time(): void
    {
        $before = new DateTimeImmutable();
        $now = new SystemClock()->now();
        $after = new DateTimeImmutable();

        $this->assertGreaterThanOrEqual($before, $now);
        $this->assertLessThanOrEqual($after, $now);
    }
}
