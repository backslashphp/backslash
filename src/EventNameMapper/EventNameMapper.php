<?php

declare(strict_types=1);

namespace Backslash\EventNameMapper;

/**
 * Maps event classes to stored event names with its adapter, through a chain of middlewares. The last middleware
 * added runs first.
 */
final class EventNameMapper implements EventNameMapperInterface
{
    private AdapterInterface $adapter;

    /** @var MiddlewareInterface[] */
    private array $middlewares = [];

    private ?EventNameMapperInterface $chain = null;

    public function __construct(AdapterInterface $adapter)
    {
        $this->adapter = $adapter;
        $this->middlewares = [];
        $this->chainMiddlewares();
    }

    public function getAdapter(): AdapterInterface
    {
        return $this->adapter;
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
     * Adds a middleware inside the others, closest to the adapter: it runs last.
     */
    public function addInnerMiddleware(MiddlewareInterface $middleware): void
    {
        array_unshift($this->middlewares, $middleware);
        $this->chainMiddlewares();
    }

    /**
     * Returns the middlewares, from the innermost to the outermost.
     *
     * @return MiddlewareInterface[]
     */
    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }

    public function toClass(string $eventName): string
    {
        return $this->chain->toClass($eventName);
    }

    public function toName(string $eventClass): string
    {
        return $this->chain->toName($eventClass);
    }

    private function chainMiddlewares(): void
    {
        $this->chain = array_reduce(
            $this->middlewares,
            fn (EventNameMapperInterface $carry, MiddlewareInterface $item): EventNameMapperInterface => new MiddlewareDelegator(
                $item,
                $carry,
            ),
            $this->adapter,
        );
    }
}
