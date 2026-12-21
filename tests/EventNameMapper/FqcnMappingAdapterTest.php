<?php

declare(strict_types=1);

namespace Backslash\EventNameMapper;

use Backslash\Shared\Event\StudentRegisteredEvent;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class FqcnMappingAdapterTest extends TestCase
{
    #[Test]
    public function it_maps_class_to_name(): void
    {
        $mapper = new EventNameMapper(new FqcnMappingAdapter());

        $name = $mapper->toName(StudentRegisteredEvent::class);

        $this->assertEquals(StudentRegisteredEvent::class, $name);
    }

    #[Test]
    public function it_maps_name_to_class(): void
    {
        $mapper = new EventNameMapper(new FqcnMappingAdapter());

        $class = $mapper->toClass(StudentRegisteredEvent::class);

        $this->assertEquals(StudentRegisteredEvent::class, $class);
    }
}
