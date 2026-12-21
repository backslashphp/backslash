<?php

declare(strict_types=1);

namespace Backslash\EventStore;

use Backslash\Event\RecordedEventStream;
use Backslash\EventBus\EventBusInterface;
use Backslash\EventBus\EventHandlerInterface;
use Closure;

/**
 * Remembers what it publishes, and runs an optional callback on each publication.
 */
class RecordingEventBus implements EventBusInterface
{
    /** @var list<RecordedEventStream> */
    public array $published = [];

    public ?Closure $onPublish = null;

    public function publish(RecordedEventStream $stream): void
    {
        $this->published[] = $stream;
        if ($this->onPublish !== null) {
            ($this->onPublish)($stream);
        }
    }

    public function subscribe(string $eventClass, EventHandlerInterface $subscriber): void
    {
    }

    public function subscribeAll(EventHandlerInterface $subscriber): void
    {
    }
}
