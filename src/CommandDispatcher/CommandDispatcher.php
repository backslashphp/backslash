<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

/**
 * Routes commands to their handlers, through a chain of middlewares. The last middleware added runs first.
 */
final class CommandDispatcher implements CommandDispatcherInterface
{
    private Router $router;

    /** @var list<MiddlewareInterface> */
    private array $middlewares;

    private CommandDispatcherInterface $chain;

    public function __construct()
    {
        $this->router = new Router();
        $this->middlewares = [];
        $this->chainMiddlewares();
    }

    public function dispatch(object $command): void
    {
        $this->chain->dispatch($command);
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

    /**
     * Registers the handler of a command class. A command class has one handler: registering another one replaces it.
     *
     * @param class-string $commandClass
     */
    public function registerHandler(string $commandClass, CommandHandlerInterface $handler): void
    {
        $this->router->registerHandler($commandClass, $handler);
    }

    private function chainMiddlewares(): void
    {
        $this->chain = array_reduce(
            $this->middlewares,
            fn (
                CommandDispatcherInterface $carry,
                MiddlewareInterface $item,
            ): CommandDispatcherInterface => new MiddlewareDelegator($item, $carry),
            $this->router,
        );
    }
}
