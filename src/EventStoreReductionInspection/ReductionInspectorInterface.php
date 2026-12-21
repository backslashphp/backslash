<?php

declare(strict_types=1);

namespace Backslash\EventStoreReductionInspection;

use Backslash\EventStore\InspectorInterface;

/**
 * An inspector that reduces the events of its selection to a value, for example a count or a statistic computed on
 * demand.
 */
interface ReductionInspectorInterface extends InspectorInterface
{
    /**
     * Returns the value computed from the events inspected since the last reset.
     */
    public function getResult(): mixed;

    /**
     * Forgets the events inspected so far, before a new reduction.
     */
    public function reset(): void;
}
