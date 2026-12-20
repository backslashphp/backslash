<?php

declare(strict_types=1);

namespace Backslash\StreamEnricher;

use Backslash\Event\RecordedEventStream;

/**
 * @deprecated Will be removed in Backslash 5.0, where a metadata provider called by the model's record() replaces stream enrichers.
 */
interface StreamEnricherInterface
{
    public function enrich(RecordedEventStream $stream): RecordedEventStream;
}
