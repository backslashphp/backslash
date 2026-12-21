<?php

declare(strict_types=1);

namespace Backslash\EventStore\Query;

use Backslash\Event\EventInterface;

final readonly class EventClass
{
    /** @var list<class-string<EventInterface>> */
    public array $classes;

    /** @param list<class-string<EventInterface>> $classes */
    private function __construct(array $classes)
    {
        $this->classes = $classes;
    }

    /**
     * Matches events of any of the given classes. At least one class is required: an empty list would silently
     * widen the selection to every class.
     *
     * @param class-string<EventInterface> $class
     * @param class-string<EventInterface> ...$classes
     */
    public static function in(string $class, string ...$classes): self
    {
        return new self(array_values([$class, ...$classes]));
    }
}
