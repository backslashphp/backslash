<?php

declare(strict_types=1);

namespace Backslash\CommandDispatcher;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class CommandHandlerTraitTest extends TestCase
{
    #[Test]
    public function it_handles_a_command_without_exception(): void
    {
        $bus = new CommandDispatcher();
        $bus->registerHandler(TestCommand::class, new SuccessfulCommandHandler());
        $bus->dispatch(new TestCommand());
        $this->assertTrue(true); // We are not expecting any exception to this point.
    }

    #[Test]
    public function it_throws_an_exception_if_no_handler_method_implemented(): void
    {
        $this->expectException(HandlerMethodNotFoundException::class);
        $this->expectExceptionMessage(
            'Command handler ' . FailingCommandHandler::class . ' cannot handle command ' . TestCommand::class
            . ': method "handleTestCommand" must be implemented.',
        );
        $bus = new CommandDispatcher();
        $bus->registerHandler(TestCommand::class, new FailingCommandHandler());
        $bus->dispatch(new TestCommand());
    }

    #[Test]
    public function it_throws_an_exception_if_no_handler_is_registered(): void
    {
        $this->expectException(CommandHandlerNotFoundException::class);
        $this->expectExceptionMessage('No handler is registered for command ' . TestCommand::class . '.');
        $bus = new CommandDispatcher();
        $bus->dispatch(new TestCommand());
    }
}
