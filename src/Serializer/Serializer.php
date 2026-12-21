<?php

declare(strict_types=1);

namespace Backslash\Serializer;

/**
 * Serializes values with its adapter, through a chain of middlewares. The last middleware added runs first.
 */
final class Serializer implements SerializerInterface
{
    private AdapterInterface $adapter;

    /** @var MiddlewareInterface[] */
    private array $middlewares = [];

    private ?SerializerInterface $chain = null;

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

    public function serialize(mixed $value): string
    {
        return $this->chain->serialize($value);
    }

    public function deserialize(string $payload, ?string $type = null): mixed
    {
        return $this->chain->deserialize($payload, $type);
    }

    private function chainMiddlewares(): void
    {
        $this->chain = array_reduce(
            $this->middlewares,
            fn (SerializerInterface $carry, MiddlewareInterface $item): SerializerInterface => new MiddlewareDelegator(
                $item,
                $carry,
            ),
            $this->adapter,
        );
    }
}
