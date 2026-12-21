<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

trait HandleCommandTrait
{
    public function handle(object $command): void
    {
        $classParts = explode('\\', $command::class);
        $method = 'handle' . end($classParts);

        if (!method_exists($this, $method)) {
            throw HandlerMethodNotFoundException::forCommand($command, $method, $this);
        }
        $this->$method($command);
    }
}
