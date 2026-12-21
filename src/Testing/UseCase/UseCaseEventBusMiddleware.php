<?php

declare(strict_types=1);

namespace Backslash\Testing\UseCase;

use Backslash\Event\PendingEvents;
use Backslash\EventBus\EventPublisherInterface;
use Backslash\EventBus\MiddlewareInterface;

/**
 * Traces the events published by the when() part of a use case.
 *
 * @internal
 */
final class UseCaseEventBusMiddleware implements MiddlewareInterface
{
    private PendingEvents $trace;

    private bool $tracing = false;

    public function __construct()
    {
        $this->trace = new PendingEvents();
    }

    public function publish(PendingEvents $events, EventPublisherInterface $next): void
    {
        $next->publish($events);
        if ($this->tracing) {
            $this->trace = new PendingEvents(...$this->trace->events, ...$events->events);
        }
    }

    public function startTracing(): void
    {
        if ($this->tracing) {
            return;
        }
        $this->tracing = true;
        $this->trace = new PendingEvents();
    }

    public function stopTracing(): void
    {
        $this->tracing = false;
    }

    public function clearTrace(): void
    {
        $this->trace = new PendingEvents();
    }

    public function isTracing(): bool
    {
        return $this->tracing;
    }

    public function getTracedEvents(): PendingEvents
    {
        return $this->trace;
    }
}
