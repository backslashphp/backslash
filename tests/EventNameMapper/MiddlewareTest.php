<?php

declare(strict_types=1);

namespace Backslash\EventNameMapper;

use Backslash\Shared\Event\StudentRegisteredEvent;
use Backslash\Shared\Output;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class MiddlewareTest extends TestCase
{
    #[Test]
    public function it_executes_middlewares_in_lifo_order(): void
    {
        $output = new Output();
        $mw1 = new TestMiddleware('mw1', $output);
        $mw2 = new TestMiddleware('mw2', $output);
        $mw3 = new TestMiddleware('mw3', $output);

        $mapper = new EventNameMapper(new FqcnMappingAdapter());
        $mapper->addMiddleware($mw1);
        $mapper->addMiddleware($mw2);
        $mapper->addMiddleware($mw3);

        $mapper->toClass($mapper->toName(StudentRegisteredEvent::class));
        $this->assertEquals(
            $output->read(),
            [
                'before toName mw3',
                'before toName mw2',
                'before toName mw1',
                'after toName mw1',
                'after toName mw2',
                'after toName mw3',
                'before toClass mw3',
                'before toClass mw2',
                'before toClass mw1',
                'after toClass mw1',
                'after toClass mw2',
                'after toClass mw3',
            ],
        );
    }

    #[Test]
    public function it_adds_inner_middleware_closest_to_core(): void
    {
        $output = new Output();

        $mapper = new EventNameMapper(new FqcnMappingAdapter());
        $mapper->addMiddleware(new TestMiddleware('outer', $output));
        $mapper->addInnerMiddleware(new TestMiddleware('inner', $output));

        $mapper->toName(StudentRegisteredEvent::class);
        $this->assertEquals(
            [
                'before toName outer',
                'before toName inner',
                'after toName inner',
                'after toName outer',
            ],
            $output->read(),
        );
    }
}
