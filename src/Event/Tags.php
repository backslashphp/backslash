<?php

declare(strict_types=1);

namespace Backslash\Event;

use InvalidArgumentException;
use NoDiscard;

/**
 * The tags of an event, as in the DCB specification: values by name, usually the identifiers of the entities the event
 * concerns. A value is a string, or a list of strings when the event concerns several entities of the same kind.
 */
final readonly class Tags
{
    /** @var array<string, string|list<string>> */
    private array $tags;

    /**
     * @param  array<string, string|list<string>> $tags
     * @throws InvalidArgumentException           If a name is not a string, or a value is not a string or a list of
     *                                            strings.
     */
    public function __construct(array $tags)
    {
        foreach ($tags as $key => $value) {
            $this->assertKeyIsString($key);
            $this->assertValueIsStringOrArrayOfStrings($value);
        }
        $this->tags = $tags;
    }

    /**
     * Returns a copy with the tag added, or replaced if the name is already present.
     *
     * @param  string|list<string>      $value
     * @throws InvalidArgumentException If the value is not a string or a list of strings.
     */
    #[NoDiscard]
    public function with(string $name, string|array $value): self
    {
        $this->assertValueIsStringOrArrayOfStrings($value);
        return clone($this, ['tags' => array_replace($this->tags, [$name => $value])]);
    }

    /** @return array<string, string|list<string>> */
    public function toArray(): array
    {
        return $this->tags;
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
