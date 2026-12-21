<?php

declare(strict_types=1);

namespace Backslash\Event;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class MetadataTest extends TestCase
{
    #[Test]
    public function it_adds_values_without_changing_the_original(): void
    {
        $metadata = new Metadata();

        $extended = $metadata->with('tenantId', 'A');

        $this->assertFalse($metadata->has('tenantId'));
        $this->assertSame('A', $extended->get('tenantId'));
        $this->assertNull($extended->get('unknown'));
    }

    #[Test]
    public function it_replaces_a_value(): void
    {
        $metadata = (new Metadata())->with('tenantId', 'A')->with('tenantId', 'B');

        $this->assertSame(['tenantId' => 'B'], $metadata->toArray());
    }

    #[Test]
    public function it_keeps_numeric_keys(): void
    {
        $metadata = (new Metadata())->with('123', 'first')->with('456', 'second');

        $this->assertSame('first', $metadata->get('123'));
        $this->assertSame('second', $metadata->get('456'));
        $this->assertCount(2, $metadata->toArray());
    }
}
