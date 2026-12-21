<?php

declare(strict_types=1);

namespace Backslash\EventStore\Query;

use ArgumentCountError;
use Backslash\Shared\Event\CourseCreatedEvent;
use Backslash\Shared\Event\StudentRegisteredEvent;
use Error;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class QueryTest extends TestCase
{
    #[Test]
    public function it_combines_filters_of_an_item(): void
    {
        $query = new Query(
            EventClass::in(StudentRegisteredEvent::class),
            EventClass::in(CourseCreatedEvent::class),
            Identifier::is('studentId', '1'),
            Metadata::is('tenantId', 'A'),
        );

        $this->assertCount(1, $query->items);
        $item = $query->items[0];
        $this->assertSame([StudentRegisteredEvent::class, CourseCreatedEvent::class], $item->eventClasses);
        $this->assertSame('studentId', $item->identifiers[0]->name);
        $this->assertSame('1', $item->identifiers[0]->value);
        $this->assertSame('tenantId', $item->metadata[0]->name);
        $this->assertSame('A', $item->metadata[0]->value);
    }

    #[Test]
    public function it_adds_items_without_changing_the_original_query(): void
    {
        $query = new Query(Identifier::is('studentId', '1'));

        $extended = $query->or(Identifier::is('courseId', 'MATH101'));

        $this->assertCount(1, $query->items);
        $this->assertCount(2, $extended->items);
    }

    #[Test]
    public function it_adds_filters_to_an_item_without_changing_the_original_item(): void
    {
        $item = new QueryItem(Identifier::is('studentId', '1'));

        $extended = $item->with(EventClass::in(StudentRegisteredEvent::class));

        $this->assertSame([], $item->eventClasses);
        $this->assertSame([StudentRegisteredEvent::class], $extended->eventClasses);
        $this->assertCount(1, $extended->identifiers);
    }

    #[Test]
    public function it_requires_at_least_one_event_class(): void
    {
        $this->expectException(ArgumentCountError::class);
        EventClass::in(...[]);
    }

    #[Test]
    public function it_cannot_be_modified(): void
    {
        $query = new Query(Identifier::is('studentId', '1'));

        $this->expectException(Error::class);
        $query->items = [];
    }
}
