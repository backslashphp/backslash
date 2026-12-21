<?php

declare(strict_types=1);

namespace Backslash\EventNameMapper;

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

    public function addMiddleware(MiddlewareInterface $middleware): void
    {
        $this->middlewares[] = $middleware;
        $this->chainMiddlewares();
    }

    public function addInnerMiddleware(MiddlewareInterface $middleware): void
    {
        array_unshift($this->middlewares, $middleware);
        $this->chainMiddlewares();
    }

    /** @return MiddlewareInterface[] */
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
