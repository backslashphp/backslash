<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\PendingEvent;

/**
 * Creates the real handler on the first event it handles, so that subscribing handlers does not instantiate them and
 * their dependencies.
 */
final class EventHandlerProxy implements EventHandlerInterface
{
    /** @var callable */
    private $resolver;

    private ?EventHandlerInterface $handler = null;

    /**
     * @param callable(): EventHandlerInterface $resolver Called once, to create the real handler.
     */
    public function __construct(callable $resolver)
    {
        $this->resolver = $resolver;
    }

    public function handle(PendingEvent $event): void
    {
        if (!$this->handler) {
            $resolver = $this->resolver;
            $this->handler = $resolver();
        }
        $this->handler->handle($event);
    }
}
