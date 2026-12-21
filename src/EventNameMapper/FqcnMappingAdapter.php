<?php

declare(strict_types=1);

namespace Backslash\EventNameMapper;

final class FqcnMappingAdapter implements AdapterInterface
{
    public function toClass(string $eventName): string
    {
        return $eventName;
    }

    public function toName(string $eventClass): string
    {
        return $eventClass;
    }
}
