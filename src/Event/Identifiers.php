<?php

declare(strict_types=1);

namespace Backslash\Event;

use InvalidArgumentException;
use NoDiscard;

/**
 * The identifiers of the entities an event concerns, by name. A value is a string, or a list of strings when the event
 * concerns several entities of the same kind.
 */
final readonly class Identifiers
{
    /** @var array<string, string|list<string>> */
    private array $identifiers;

    /**
     * @param  array<string, string|list<string>> $identifiers
     * @throws InvalidArgumentException           If a name is not a string, or a value is not a string or a list of
     *                                            strings.
     */
    public function __construct(array $identifiers)
    {
        foreach ($identifiers as $key => $value) {
            $this->assertKeyIsString($key);
            $this->assertValueIsStringOrArrayOfStrings($value);
        }
        $this->identifiers = $identifiers;
    }

    /**
     * Returns a copy with the identifier added, or replaced if the name is already present.
     *
     * @param  string|list<string>      $value
     * @throws InvalidArgumentException If the value is not a string or a list of strings.
     */
    #[NoDiscard]
    public function with(string $name, string|array $value): self
    {
        $this->assertValueIsStringOrArrayOfStrings($value);
        return clone($this, ['identifiers' => array_replace($this->identifiers, [$name => $value])]);
    }

    /** @return array<string, string|list<string>> */
    public function toArray(): array
    {
        return $this->identifiers;
    }

    private function assertKeyIsString(mixed $key): void
    {
        if (!is_string($key)) {
            throw new InvalidArgumentException('Key must be a string.');
        }
    }

    private function assertValueIsStringOrArrayOfStrings(mixed $value): void
    {
        if (is_string($value)) {
            return;
        }
        if (
            is_array($value)
            && array_is_list($value)
            && empty(array_filter($value, fn ($item) => !is_string($item)))
        ) {
            return;
        }
        throw new InvalidArgumentException('Value must be a string or an array of strings.');
    }
}
