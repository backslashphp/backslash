<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

/**
 * Handles the commands it is registered for, usually by loading a model, calling a decision and storing its changes.
 */
interface CommandHandlerInterface
{
    public function handle(object $command): void;
}
