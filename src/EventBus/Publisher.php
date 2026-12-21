<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\PendingEvent;
use Backslash\Event\PendingEvents;

/**
 * @internal
 */
final class Publisher implements EventPublisherInterface
{
    /** @var array<string, list<EventHandlerInterface>> */
    private array $subscribers = [];

    /** @var list<EventHandlerInterface> */
    private array $globalSubscribers = [];

    public function publish(PendingEvents $events): void
    {
        foreach ($events as $event) {
            $this->forwardToSubscribers($event);
        }
    }

    public function subscribe(string $eventClass, EventHandlerInterface $subscriber): void
    {
        $this->subscribers[$eventClass][] = $subscriber;
    }

    public function subscribeAll(EventHandlerInterface $subscriber): void
    {
        $this->globalSubscribers[] = $subscriber;
    }

    private function forwardToSubscribers(PendingEvent $event): void
    {
        $subscribers = $this->subscribers[$event->event::class] ?? [];
        foreach ($subscribers as $subscriber) {
            $subscriber->handle($event);
        }

        foreach ($this->globalSubscribers as $subscriber) {
            if (!in_array($subscriber, $subscribers, true)) {
                $subscriber->handle($event);
            }
        }
    }
}
