<?php

declare(strict_types=1);

namespace Backslash\EventNameResolver;

use Backslash\Shared\Event\CourseCreatedEvent;
use Backslash\Shared\Event\StudentRegisteredEvent;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class StaticMappingAdapterTest extends TestCase
{
    #[Test]
    public function it_maps_classes_and_names_both_ways(): void
    {
        $resolver = new EventNameResolver(new StaticMappingAdapter([
            StudentRegisteredEvent::class => 'student-registered',
            CourseCreatedEvent::class => 'course-created',
        ]));

        $this->assertSame('student-registered', $resolver->resolveName(StudentRegisteredEvent::class));
        $this->assertSame('course-created', $resolver->resolveName(CourseCreatedEvent::class));
        $this->assertSame(StudentRegisteredEvent::class, $resolver->resolveClass('student-registered'));
        $this->assertSame(CourseCreatedEvent::class, $resolver->resolveClass('course-created'));
    }

    #[Test]
    public function it_refuses_two_classes_with_the_same_name(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('student-registered');

        new StaticMappingAdapter([
            StudentRegisteredEvent::class => 'student-registered',
            CourseCreatedEvent::class => 'student-registered',
        ]);
    }

    #[Test]
    public function it_fails_on_an_unmapped_class(): void
    {
        $adapter = new StaticMappingAdapter([StudentRegisteredEvent::class => 'student-registered']);

        $this->expectException(EventNameMappingException::class);
        $this->expectExceptionMessage(CourseCreatedEvent::class);
        $adapter->resolveName(CourseCreatedEvent::class);
    }

    #[Test]
    public function it_fails_on_an_unmapped_name(): void
    {
        $adapter = new StaticMappingAdapter([StudentRegisteredEvent::class => 'student-registered']);

        $this->expectException(EventNameMappingException::class);
        $this->expectExceptionMessage('course-created');
        $adapter->resolveClass('course-created');
    }
}
