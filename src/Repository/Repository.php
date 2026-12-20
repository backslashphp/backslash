<?php

declare(strict_types=1);

namespace Backslash\Repository;

use Backslash\EventStore\Query\Query;
use Backslash\Model\ModelInterface;

final class Repository implements RepositoryInterface
{
    private AdapterInterface $adapter;

    /** @var MiddlewareInterface[] */
    private array $middlewares;

    private RepositoryInterface $chain;

    public function __construct(AdapterInterface $adapter)
    {
        $this->adapter = $adapter;
        $this->middlewares = [];
        $this->chainMiddlewares();
    }

    /**
     * @template T of ModelInterface
     * @param  class-string<T> $modelClass
     * @return T
     */
    public function loadModel(string $modelClass, ?Query $query): ModelInterface
    {
        return $this->chain->loadModel($modelClass, $query);
    }

    public function storeChanges(ModelInterface $model): void
    {
        $this->chain->storeChanges($model);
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

    private function chainMiddlewares(): void
    {
        $this->chain = array_reduce(
            $this->middlewares,
            fn (RepositoryInterface $carry, MiddlewareInterface $item): RepositoryInterface => new MiddlewareDelegator(
                $item,
                $carry,
            ),
            $this->adapter,
        );
    }
}
