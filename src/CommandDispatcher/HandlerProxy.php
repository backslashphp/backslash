<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

/**
 * Creates the real handler on the first command it handles, so that registering handlers does not instantiate them
 * and their dependencies.
 */
final class HandlerProxy implements HandlerInterface
{
    /** @var callable */
    private $resolver;

    private ?HandlerInterface $handler = null;

    /**
     * @param callable(): HandlerInterface $resolver Called once, to create the real handler.
     */
    public function __construct(callable $resolver)
    {
        $this->resolver = $resolver;
    }

    public function handle(object $command): void
    {
        if (!$this->handler) {
            $resolver = $this->resolver;
            $this->handler = $resolver();
        }
        $this->handler->handle($command);
    }
}
