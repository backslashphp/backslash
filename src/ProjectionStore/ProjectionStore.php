<?php

declare(strict_types=1);

namespace Backslash\ProjectionStore;

use Backslash\Projection\ProjectionInterface;

/**
 * Finds, stores and removes projections with its adapter, through a chain of middlewares. The last middleware added
 * runs first.
 */
final class ProjectionStore implements ProjectionStoreInterface
{
    private TransactionalStore $store;

    /** @var list<MiddlewareInterface> */
    private array $middlewares;

    private ProjectionStoreInterface $chain;

    public function __construct(AdapterInterface $adapter)
    {
        $this->store = new TransactionalStore($adapter);
        $this->middlewares = [];
        $this->chainMiddlewares();
    }

    /**
     * The adapter is reachable for what the projection store does not offer, such as setting up its storage.
     */
    public function getAdapter(): AdapterInterface
    {
        return $this->store->getAdapter();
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
     * Adds a middleware inside the others, closest to the unit of work: it runs last.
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

    public function find(string $id, string $class): ProjectionInterface
    {
        return $this->chain->find($id, $class);
    }

    public function has(string $id, string $class): bool
    {
        return $this->chain->has($id, $class);
    }

    public function store(ProjectionInterface $projection): void
    {
        $this->chain->store($projection);
    }

    public function remove(string $id, string $class): void
    {
        $this->chain->remove($id, $class);
    }

    public function purgeBy(string $class): void
    {
        $this->chain->purgeBy($class);
    }

    public function commit(): void
    {
        $this->chain->commit();
    }

    public function rollback(): void
    {
        $this->chain->rollback();
    }

    public function purge(): void
    {
        $this->chain->purge();
    }

    private function chainMiddlewares(): void
    {
        $this->chain = array_reduce(
            $this->middlewares,
            fn (
                ProjectionStoreInterface $carry,
                MiddlewareInterface $item,
            ): ProjectionStoreInterface => new MiddlewareDelegator($item, $carry),
            $this->store,
        );
    }
}
