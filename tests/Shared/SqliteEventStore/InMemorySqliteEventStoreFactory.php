<?php

declare(strict_types=1);

namespace Backslash\Shared\SqliteEventStore;

use Backslash\EventNameMapper\FqcnMappingAdapter;
use Backslash\SqliteEventStore\JsonEventSerializer;
use Backslash\SqliteEventStore\JsonMetadataSerializer;
use Backslash\SqliteEventStore\SqliteEventStoreAdapter;
use Pdo\Sqlite;

class InMemorySqliteEventStoreFactory
{
    public static function build(): SqliteEventStoreAdapter
    {
        $pdo = new Sqlite('sqlite::memory:');
        $eventNameMapper = new FqcnMappingAdapter();
        $adapter = new SqliteEventStoreAdapter(
            $pdo,
            $eventNameMapper,
            new JsonEventSerializer($eventNameMapper),
            new JsonMetadataSerializer(),
        );
        $adapter->setupDatabase();
        return $adapter;
    }
}
