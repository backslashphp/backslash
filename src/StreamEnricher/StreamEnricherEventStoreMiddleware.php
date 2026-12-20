<?php

declare(strict_types=1);

namespace Backslash\StreamEnricher;

use Backslash\Event\RecordedEventStream;
use Backslash\EventStore\EventStoreInterface;
use Backslash\EventStore\InspectorInterface;
use Backslash\EventStore\MiddlewareInterface;
use Backslash\EventStore\Query\Query;
use Backslash\EventStore\StoredRecordedEventStream;

/**
 * @deprecated Will be removed in Backslash 5.0, where a metadata provider called by the model's record() replaces stream enrichers.
 */
final class StreamEnricherEventStoreMiddleware implements MiddlewareInterface
{
    private StreamEnricherInterface $enricher;

    public function __construct(StreamEnricherInterface $enricher)
    {
        $this->enricher = $enricher;
    }

    public function fetch(?Query $query, int $fromSequence, EventStoreInterface $next): StoredRecordedEventStream
    {
        return $next->fetch($query, $fromSequence);
    }

    public function append(RecordedEventStream $stream, ?Query $concurrencyCheck, ?int $expectedSequence, EventStoreInterface $next): void
    {
        $next->append($this->enricher->enrich($stream), $concurrencyCheck, $expectedSequence);
    }

    public function inspect(InspectorInterface $inspector, EventStoreInterface $next): void
    {
        $next->inspect($inspector);
    }

    public function purge(EventStoreInterface $next): void
    {
        $next->purge();
    }
}
