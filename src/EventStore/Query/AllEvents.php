<?php

declare(strict_types=1);

namespace Backslash\EventStore\Query;

/**
 * Selects every event. As an append condition, fails if any event follows the expected position.
 */
final readonly class AllEvents
{
}
