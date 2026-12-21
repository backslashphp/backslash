<?php

declare(strict_types=1);

namespace Backslash\EventStore\Query;

/**
 * Selects no event. As an append condition, checks nothing: there is no consistency boundary.
 */
final readonly class NoEvents
{
}
