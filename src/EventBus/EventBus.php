<?php

declare(strict_types=1);

namespace Backslash\EventBus;

use Backslash\Event\PendingEvents;

/**
 * Publishes events to the handlers subscribed to them, through a chain of middlewares. The last middleware added runs
 * first.
 */
final class EventBus implements EventBusInterface
{
    private Publisher $publisher;

    /** @var list<MiddlewareInterface> */
    private array $middlewares;

    private EventPublisherInterface $chain;

    public function __construct()
    {
        $this->publisher = new Publisher();
        $this->middlewares = [];
        $this->chainMiddlewares();
    }

    /**
     * Adds a middleware around the others: it runs first.
     */
    public function addMiddleware(MiddlewareInterface $middleware): void
    {
        $this->middlewares[] = $middleware;
        $this->chainMiddlewares();
    }

    /**
     * Adds a middleware inside the others, closest to the handlers: it runs last.
     */
    public function addInnerMiddleware(MiddlewareInterface $middleware): void
    {
        array_unshift($this->middlewares, $middleware);
        $this->chainMiddlewares();
    }

    /**
     * Returns the middlewares, from the innermost to the outermost.
     *
     * @return list<MiddlewareInterface>
     */
    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }

    public function publish(PendingEvents $events): void
    {
        $this->chain->publish($events);
    }

    public function subscribe(string $eventClass, EventHandlerInterface $subscriber): void
    {
        $this->publisher->subscribe($eventClass, $subscriber);
    }

    public function subscribeAll(EventHandlerInterface $subscriber): void
    {
        $this->publisher->subscribeAll($subscriber);
    }

    private function chainMiddlewares(): void
    {
        $this->chain = array_reduce(
            $this->middlewares,
            fn (
                EventPublisherInterface $carry,
                MiddlewareInterface $item,
            ): EventPublisherInterface => new MiddlewareDelegator($item, $carry),
            $this->publisher,
        );
    }
}
