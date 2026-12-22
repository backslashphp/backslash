<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

/**
 * Routes each command to a method of the handler named after the command's short class name: a RegisterStudentCommand
 * goes to handleRegisterStudentCommand().
 */
trait CommandHandlerTrait
{
    /**
     * @throws HandlerMethodNotFoundException If the handler has no method for the command.
     */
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
