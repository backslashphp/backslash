<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase;

use Backslash\Event\Metadata;
use Backslash\Event\PendingEvent;
use Backslash\Event\PendingEvents;
use Backslash\EventBus\EventBus;
use Backslash\Shared\Event\StudentRegisteredEvent;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use DateTimeImmutable;

class UseCaseEventBusMiddlewareTest extends TestCase
{
    #[Test]
    public function it_publishes_events_without_tracing(): void
    {
        $trace = new UseCaseEventBusMiddleware();
        $trace->stopTracing();

        $eventBus = new EventBus();
        $eventBus->addMiddleware($trace);
        $eventBus->publish(new PendingEvents(
            new PendingEvent(new StudentRegisteredEvent('1', 'John'), new Metadata(), new DateTimeImmutable()),
        ));

        $this->assertEmpty($trace->getTracedEvents());
    }

    #[Test]
    public function it_publishes_and_traces_events(): void
    {
        $trace = new UseCaseEventBusMiddleware();
        $trace->startTracing();

        $eventBus = new EventBus();
        $eventBus->addMiddleware($trace);
        $eventBus->publish(new PendingEvents(
            new PendingEvent(new StudentRegisteredEvent('1', 'John'), new Metadata(), new DateTimeImmutable()),
        ));

        $this->assertCount(1, $trace->getTracedEvents());

        $trace->clearTrace();
        $this->assertEmpty($trace->getTracedEvents());
    }

    #[Test]
    public function it_starts_and_stops_tracing(): void
    {
        $trace = new UseCaseEventBusMiddleware();
        $this->assertFalse($trace->isTracing());

        $trace->startTracing();
        $this->assertTrue($trace->isTracing());

        $trace->stopTracing();
        $this->assertFalse($trace->isTracing());
    }
}
