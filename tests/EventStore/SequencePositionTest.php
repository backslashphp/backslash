<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\EventStore\Query\AllEvents;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class SequencePositionTest extends TestCase
{
    #[Test]
    public function it_compares_positions(): void
    {
        $three = new SequencePosition(3);

        $this->assertTrue($three->equals(new SequencePosition(3)));
        $this->assertTrue($three->isAfter(new SequencePosition(2)));
        $this->assertFalse($three->isAfter(new SequencePosition(3)));
        $this->assertTrue($three->isBefore(new SequencePosition(4)));
        $this->assertSame(3, $three->value);
    }

    #[Test]
    public function it_accepts_zero(): void
    {
        $this->assertSame(0, (new SequencePosition(0))->value);
    }

    #[Test]
    public function it_refuses_a_negative_position(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SequencePosition(-1);
    }

    #[Test]
    public function it_reads_forward_after_a_position(): void
    {
        $options = ReadOptions::forward(new SequencePosition(1000), 500);

        $this->assertFalse($options->backwards);
        $this->assertSame(1000, $options->afterSequence->value);
        $this->assertSame(500, $options->limit);
    }

    #[Test]
    public function it_reads_everything_forward_by_default(): void
    {
        $options = ReadOptions::forward();

        $this->assertFalse($options->backwards);
        $this->assertSame(0, $options->afterSequence->value);
        $this->assertNull($options->limit);
    }

    #[Test]
    public function it_reads_backwards_from_the_end(): void
    {
        $options = ReadOptions::backwards(1);

        $this->assertTrue($options->backwards);
        $this->assertSame(0, $options->afterSequence->value);
        $this->assertSame(1, $options->limit);
    }

    #[Test]
    public function it_refuses_a_limit_below_one(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ReadOptions::forward(limit: 0);
    }

    #[Test]
    public function it_builds_an_append_condition_without_a_position(): void
    {
        $condition = new AppendCondition(new AllEvents());

        $this->assertInstanceOf(AllEvents::class, $condition->failIfEventsMatch);
        $this->assertSame(0, $condition->after->value);
    }
}
