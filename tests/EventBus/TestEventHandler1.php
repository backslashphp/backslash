<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\EventInterface;
use Backslash\Event\PendingEvent;
use Backslash\Shared\Event\StudentRegisteredEvent;

class TestEventHandler1 implements EventHandlerInterface
{
    use EventHandlerTrait;

    /** @var EventInterface[] */
    private array $handledEvents = [];

    /** @var PendingEvent[] */
    private array $handledEnvelopes = [];

    public static function getSubscribedEventClasses(): array
    {
        return [
            StudentRegisteredEvent::class,
        ];
    }

    /** @return EventInterface[] */
    public function getHandledEvents(): array
    {
        return $this->handledEvents;
    }

    /** @return PendingEvent[] */
    public function getHandledEnvelopes(): array
    {
        return $this->handledEnvelopes;
    }

    private function handleStudentRegisteredEvent(StudentRegisteredEvent $event, PendingEvent $envelope): void
    {
        $this->handledEvents[] = $event;
        $this->handledEnvelopes[] = $envelope;
    }
}
