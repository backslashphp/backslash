<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

/**
 * Routes commands to their handlers, through a chain of middlewares. The last middleware added runs first.
 */
final class Dispatcher implements DispatcherInterface
{
    private Router $router;

    /** @var MiddlewareInterface[] */
    private array $middlewares;

    private ?DispatcherInterface $chain = null;

    public function __construct()
    {
        $this->router = new Router();
        $this->middlewares = [];
        $this->chain = null;
    }

    public function dispatch(object $command): void
    {
        if (!$this->chain) {
            $this->chainMiddlewares();
        }
        $this->chain->dispatch($command);
    }

    /**
     * Adds a middleware around the others: it runs first.
     */
    public function addMiddleware(MiddlewareInterface $middleware): void
    {
        $this->middlewares[] = $middleware;
        $this->chain = null;
    }

    /**
     * Adds a middleware inside the others, closest to the handlers: it runs last.
     */
    public function addInnerMiddleware(MiddlewareInterface $middleware): void
    {
        array_unshift($this->middlewares, $middleware);
        $this->chain = null;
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

    /**
     * Registers the handler of a command class. A command class has one handler: registering another one replaces it.
     *
     * @param class-string $commandClass
     */
    public function registerHandler(string $commandClass, HandlerInterface $handler): void
    {
        $this->router->registerHandler($commandClass, $handler);
    }

    private function chainMiddlewares(): void
    {
        $this->chain = array_reduce(
            $this->middlewares,
            fn (DispatcherInterface $carry, MiddlewareInterface $item): DispatcherInterface => new DispatcherDelegator(
                $item,
                $carry,
            ),
            $this->router,
        );
    }
}
