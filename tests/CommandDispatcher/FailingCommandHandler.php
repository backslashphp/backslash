<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

class FailingCommandHandler implements CommandHandlerInterface
{
    use CommandHandlerTrait;

    public static function getHandledCommandClasses(): array
    {
        return [];
    }
}
