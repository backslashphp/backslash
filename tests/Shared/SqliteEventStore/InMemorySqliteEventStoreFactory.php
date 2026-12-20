<?php

declare(strict_types=1);

namespace Backslash\Shared\SqliteEventStore;

use Backslash\EventNameResolver\MatchingClassEventNameResolverAdapter;
use Backslash\SqliteEventStore\JsonEventSerializer;
use Backslash\SqliteEventStore\JsonMetadataSerializer;
use Backslash\SqliteEventStore\SqliteEventStoreAdapter;
use Pdo\Sqlite;
use Ramsey\Uuid\Uuid;

class InMemorySqliteEventStoreFactory
{
    public static function build(): SqliteEventStoreAdapter
    {
        $pdo = new Sqlite('sqlite::memory:');
        $eventNameResolver = new MatchingClassEventNameResolverAdapter();
        $adapter = new SqliteEventStoreAdapter(
            $pdo,
            $eventNameResolver,
            new JsonEventSerializer($eventNameResolver),
            new JsonMetadataSerializer(),
            fn () => Uuid::uuid4()->toString(),
        );
        $adapter->setupDatabase();
        return $adapter;
    }
}
