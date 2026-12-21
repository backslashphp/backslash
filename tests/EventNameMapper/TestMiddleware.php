<?php

declare(strict_types=1);

namespace Backslash\EventNameMapper;

use Backslash\Shared\Output;

class TestMiddleware implements MiddlewareInterface
{
    private string $name;

    private Output $output;

    public function __construct(string $name, Output $output)
    {
        $this->name = $name;
        $this->output = $output;
    }

    public function toClass(string $eventName, EventNameMapperInterface $next): string
    {
        $this->output->write('before toClass ' . $this->name);
        $string = $next->toClass($eventName);
        $this->output->write('after toClass ' . $this->name);
        return $string;
    }

    public function toName(string $eventClass, EventNameMapperInterface $next): string
    {
        $this->output->write('before toName ' . $this->name);
        $object = $next->toName($eventClass);
        $this->output->write('after toName ' . $this->name);
        return $object;
    }
}
